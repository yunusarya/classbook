<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends Admin_Controller
{
    public function index()
    {
        [$today, $preset, $from, $to, $f] = $this->params();
        $rows = (new BookingModel())->rowsBetween($from, $to, $f);

        if (get_str('export') === 'rank') {
            return $this->rankCsv(Analytics::summarize($rows), $from, $to);
        }
        if (get_str('export') === 'csv') {
            return $this->csv($rows, $from, $to);
        }

        $sum = Analytics::summarize($rows);
        $sort = get_str('sort') === 'hours' ? 'hours' : 'count';
        $roomModel = new RoomModel();
        $roomCount = $roomModel->countActive();
        $avail = Analytics::availableHours($from, $to, $roomCount);
        $detailPg = paginate(count($rows), 50, (int) get_str('page', '1'));

        return $this->page('admin/reports', [
            'title' => 'Laporan', 'active' => 'reports', 'charts' => true, 'today' => $today, 'preset' => $preset, 'from' => $from, 'to' => $to, 'f' => $f,
            'rows' => $rows, 'sum' => $sum, 'sort' => $sort, 'rankLect' => Analytics::rank($sum['by_lecturer'], $sort, 20), 'rankTaruna' => Analytics::rank($sum['top_taruna'], $sort, 20), 'rankRooms' => Analytics::rank($sum['by_room'], $sort, 20), 'roomCount' => $roomCount, 'avail' => $avail, 'util' => $avail > 0 ? min(100, $sum['hours'] / $avail * 100) : 0,
            'days' => fill_days($from, $to, $sum['by_day']),
            'maxRoomHours' => $sum['by_room'] ? max(array_column($sum['by_room'], 'hours')) : 0,
            'rooms' => $roomModel->options(), 'programs' => (new ProgramModel())->options(),
            'detailPg' => $detailPg, 'detail' => array_slice($rows, $detailPg['offset'], $detailPg['per']),
        ]);
    }

    private function params(): array
    {
        $today = date('Y-m-d');
        $preset = get_str('preset');
        $from = valid_date(get_str('from')) ? get_str('from') : date('Y-m-01');
        $to = valid_date(get_str('to')) ? get_str('to') : $today;
        if ($preset === 'week') {
            $from = date('Y-m-d', strtotime('monday this week'));
            $to = $today;
        } elseif ($preset === 'month') {
            $from = date('Y-m-01');
            $to = $today;
        } elseif ($preset === 'lastmonth') {
            $from = date('Y-m-01', strtotime('first day of last month'));
            $to = date('Y-m-t', strtotime('first day of last month'));
        } elseif ($preset === 'year') {
            $from = date('Y-01-01');
            $to = $today;
        }
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $f = [
            'room_id' => (int) get_str('room_id'), 'program_id' => (int) get_str('program_id'), 'semester' => (int) get_str('semester'),
            'status' => get_str('status'), 'q' => get_str('q'), 'lecturer' => get_str('lecturer'), 'campus' => get_str('campus'),
        ];
        return [$today, $preset, $from, $to, $f];
    }

    /** Halaman cetak laporan untuk manajemen (A4, siap cetak / simpan PDF). */
    public function print_report()
    {
        [$today, $preset, $from, $to, $f] = $this->params();
        $rows = (new BookingModel())->rowsBetween($from, $to, $f);
        $sum = Analytics::summarize($rows);
        $roomModel = new RoomModel();
        $roomCount = $roomModel->countActive();
        $avail = Analytics::availableHours($from, $to, $roomCount);
        $by = get_str('sort') === 'hours' ? 'hours' : 'count';
        $admin = CbAuth::admin();
        $names = [];
        if ($f['room_id']) {
            foreach ($roomModel->options() as $r) {
                if ((int) $r['id'] === $f['room_id']) {
                    $names[] = 'Ruang: ' . $r['name'];
                }
            }
        }
        if ($f['program_id']) {
            foreach ((new ProgramModel())->options() as $p) {
                if ((int) $p['id'] === $f['program_id']) {
                    $names[] = 'Program Studi: ' . $p['name'];
                }
            }
        }
        if ($f['semester']) { $names[] = 'Semester: ' . $f['semester']; }
        if ($f['campus'] !== '') { $names[] = 'Kampus: ' . $f['campus']; }
        if ($f['lecturer'] !== '') { $names[] = 'Dosen: ' . $f['lecturer']; }
        if ($f['status'] !== '') { $names[] = 'Status: ' . status_label($f['status']); }
        if ($f['q'] !== '') { $names[] = 'Pencarian: ' . $f['q']; }
        $this->load->view('admin/report_print', [
            'title' => 'Laporan Penggunaan Ruang Kelas', 'from' => $from, 'to' => $to, 'f' => $f, 'filters' => $names, 'sum' => $sum, 'rows' => $rows,
            'roomCount' => $roomCount, 'avail' => $avail, 'util' => $avail > 0 ? min(100, $sum['hours'] / $avail * 100) : 0, 'sort' => $by,
            'rankRooms' => Analytics::rank($sum['by_room'], $by, 10), 'rankLect' => Analytics::rank($sum['by_lecturer'], $by, 10), 'rankTaruna' => Analytics::rank($sum['top_taruna'], $by, 10),
            'withDetail' => get_str('detail') === '1', 'detailRows' => array_slice(array_values(array_filter($rows, static fn ($r) => $r['status'] === 'approved')), 0, 300),
            'signer' => mb_substr(get_str('signer'), 0, 80), 'signerTitle' => mb_substr(get_str('signer_title'), 0, 80), 'place' => mb_substr(get_str('place'), 0, 60),
            'admin' => $admin, 'qs' => (string) ($_SERVER['QUERY_STRING'] ?? ''),
        ]);
    }

    private function csv(array $rows, string $from, string $to)
    {
        $fm = new FieldModel();
        $fields = $fm->fields(false);
        $vals = $fm->allValues();
        $head = ['Kode', 'Tanggal', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Durasi (jam)', 'Ruang', 'NIM', 'Nama', 'Program Studi', 'Kelas', 'Semester', 'WhatsApp', 'Kampus', 'Nama Dosen', 'Mata Kuliah', 'Kelas Gabungan', 'Keperluan', 'Peserta', 'Status', 'Catatan Admin', 'Dibuat'];
        foreach ($fields as $fl) {
            $head[] = $fl['label'];
        }
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $head);
        foreach ($rows as $r) {
            $line = [
                $r['code'], $r['booking_date'], hari_id((int) date('N', strtotime($r['booking_date']))), hm($r['start_time']), hm($r['end_time']),
                str_replace('.', ',', (string) hours_between($r['start_time'], $r['end_time'])), $r['room_name'], csv_safe($r['nim']), csv_safe($r['taruna_name']),
                csv_safe($r['program_name']), csv_safe($r['class_group'] ?? ''), $r['semester'], csv_safe(wa_display($r['whatsapp'])), csv_safe($r['campus']), csv_safe($r['lecturer_name']),
                csv_safe($r['course_name']), csv_safe($r['combined_label'] ?? ''), csv_safe($r['purpose']), $r['participants'], status_label($r['status']), csv_safe($r['admin_note']), $r['created_at'],
            ];
            foreach ($fields as $fl) {
                $line[] = csv_safe($vals[(int) $r['taruna_id']][(int) $fl['id']] ?? '');
            }
            fputcsv($out, $line);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        $this->output->set_content_type('text/csv', 'UTF-8')->set_header('Content-Disposition: ' . 'attachment; filename="laporan-booking-' . $from . '_sd_' . $to . '.csv"')->set_output($csv);
        return;
    }

    private function rankCsv(array $sum, string $from, string $to)
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        $by = get_str('sort') === 'hours' ? 'hours' : 'count';
        fputcsv($out, ['Peringkat penggunaan ' . $from . ' s.d. ' . $to . ' (booking disetujui)']);
        fputcsv($out, []);
        fputcsv($out, ['RUANG (KELAS) TERPAKAI']);
        fputcsv($out, ['#', 'Ruang', 'Booking', 'Jam']);
        $i = 0;
        foreach (Analytics::rank($sum['by_room'], $by, 1000) as $n => $x) {
            fputcsv($out, [++$i, csv_safe($n), $x['count'], str_replace('.', ',', (string) round($x['hours'], 1))]);
        }
        fputcsv($out, []);
        fputcsv($out, ['DOSEN']);
        fputcsv($out, ['#', 'Dosen', 'Booking', 'Jam', 'Jumlah ruang', 'Mata kuliah']);
        $i = 0;
        foreach (Analytics::rank($sum['by_lecturer'], $by, 1000) as $n => $x) {
            fputcsv($out, [++$i, csv_safe($n), $x['count'], str_replace('.', ',', (string) round($x['hours'], 1)), count($x['rooms']), csv_safe(implode('; ', array_keys($x['courses'])))]);
        }
        fputcsv($out, []);
        fputcsv($out, ['TARUNA']);
        fputcsv($out, ['#', 'NIM', 'Nama', 'Program Studi', 'Booking', 'Jam']);
        $i = 0;
        foreach (Analytics::rank($sum['top_taruna'], $by, 1000) as $nim => $t) {
            fputcsv($out, [++$i, csv_safe((string) $nim), csv_safe($t['name']), csv_safe($t['program']), $t['count'], str_replace('.', ',', (string) round($t['hours'], 1))]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        $this->output->set_content_type('text/csv', 'UTF-8')->set_header('Content-Disposition: attachment; filename="peringkat-' . $from . '_sd_' . $to . '.csv"')->set_output($csv);
    }
}
