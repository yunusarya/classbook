<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reports extends Admin_Controller
{
    public function index()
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
            'status' => get_str('status'), 'q' => get_str('q'), 'campus' => get_str('campus'),
        ];
        $rows = (new BookingModel())->rowsBetween($from, $to, $f);

        if (get_str('export') === 'csv') {
            return $this->csv($rows, $from, $to);
        }

        $sum = Analytics::summarize($rows);
        $roomModel = new RoomModel();
        $roomCount = $roomModel->countActive();
        $avail = Analytics::availableHours($from, $to, $roomCount);
        $detailPg = paginate(count($rows), 50, (int) get_str('page', '1'));

        return $this->page('admin/reports', [
            'title' => 'Laporan', 'active' => 'reports', 'charts' => true, 'today' => $today, 'preset' => $preset, 'from' => $from, 'to' => $to, 'f' => $f,
            'rows' => $rows, 'sum' => $sum, 'roomCount' => $roomCount, 'avail' => $avail, 'util' => $avail > 0 ? min(100, $sum['hours'] / $avail * 100) : 0,
            'days' => fill_days($from, $to, $sum['by_day']),
            'maxRoomHours' => $sum['by_room'] ? max(array_column($sum['by_room'], 'hours')) : 0,
            'rooms' => $roomModel->options(), 'programs' => (new ProgramModel())->options(),
            'detailPg' => $detailPg, 'detail' => array_slice($rows, $detailPg['offset'], $detailPg['per']),
        ]);
    }

    private function csv(array $rows, string $from, string $to)
    {
        $fm = new FieldModel();
        $fields = $fm->fields(false);
        $vals = $fm->allValues();
        $head = ['Kode', 'Tanggal', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Durasi (jam)', 'Ruang', 'NIM', 'Nama', 'Kelas', 'Semester', 'WhatsApp', 'Kampus', 'Nama Dosen', 'Mata Kuliah', 'Keperluan', 'Peserta', 'Status', 'Catatan Admin', 'Dibuat'];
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
                csv_safe($r['program_name']), $r['semester'], csv_safe(wa_display($r['whatsapp'])), csv_safe($r['campus']), csv_safe($r['lecturer_name']),
                csv_safe($r['course_name']), csv_safe($r['purpose']), $r['participants'], status_label($r['status']), csv_safe($r['admin_note']), $r['created_at'],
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
}
