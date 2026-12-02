<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Attendance extends Admin_Controller
{
    private function validDate(string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : date('Y-m-d');
    }

    /** Pengecekan kehadiran dosen per tanggal (untuk HRD). */
    public function index()
    {
        $am = new AttendanceModel();
        $admin = CbAuth::admin();
        $date = $this->validDate(is_post() ? post('date') : get_str('date'));
        if (is_post()) {
            $action = post('action');
            if ($action === 'all') {
                $n = $am->markAllPresent($date, (int) $admin['id']);
                flash('success', $n . ' jadwal ditandai Hadir.');
            } elseif ($action === 'set') {
                $b = $am->find((int) post('id'));
                $st = post('status');
                if ($b) {
                    $am->set((int) $b['id'], isset(AttendanceModel::STATUSES[$st]) ? $st : null, trim(post('note')), (int) $admin['id']);
                    flash('success', 'Kehadiran disimpan.');
                }
            }
            return go('admin/attendance?date=' . $date);
        }
        $list = $am->forDate($date);
        $cnt = ['hadir' => 0, 'tidak_hadir' => 0, 'diganti' => 0, 'belum' => 0];
        foreach ($list as $r) {
            $cnt[$r['attendance'] ?: 'belum']++;
        }
        return $this->page('admin/attendance', [
            'title' => 'Kehadiran Dosen', 'active' => 'attendance', 'date' => $date, 'list' => $list, 'cnt' => $cnt,
            'prev' => date('Y-m-d', strtotime($date . ' -1 day')), 'next' => date('Y-m-d', strtotime($date . ' +1 day')),
        ]);
    }

    private function recapData(): array
    {
        $month = AttendanceModel::validMonth(get_str('month'));
        $am = new AttendanceModel();
        $rows = $am->recap($month);
        $name = mb_substr(get_str('lecturer'), 0, 120);
        return [$month, $rows, $name, $name !== '' ? $am->detail($month, $name) : []];
    }

    /** Rekap bulanan jumlah masuk tiap dosen (untuk Akademik dan HRD). */
    public function recap()
    {
        [$month, $rows, $name, $detail] = $this->recapData();
        if (get_str('export') === 'csv') {
            $out = fopen('php://temp', 'w+');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Rekap kehadiran dosen ' . bulan_id((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4)]);
            fputcsv($out, ['No', 'Dosen', 'Jadwal (sesi)', 'Hadir', 'Tidak hadir', 'Diganti hari lain', 'Belum dicek', 'Hari masuk', 'Jam hadir', 'Jam terjadwal', 'Kehadiran (%)']);
            $i = 0;
            foreach ($rows as $r) {
                $chk = (int) $r['hadir'] + (int) $r['tidak'] + (int) $r['diganti'];
                fputcsv($out, [++$i, csv_safe($r['name']), $r['sessions'], $r['hadir'], $r['tidak'], $r['diganti'], $r['belum'], $r['hari_hadir'],
                    str_replace('.', ',', (string) $r['jam_hadir']), str_replace('.', ',', (string) $r['jam_jadwal']), $chk ? round($r['hadir'] / $chk * 100) : '']);
            }
            rewind($out);
            $csv = stream_get_contents($out);
            fclose($out);
            return $this->output->set_content_type('text/csv', 'UTF-8')->set_header('Content-Disposition: attachment; filename="rekap-dosen-' . $month . '.csv"')->set_output($csv);
        }
        return $this->page('admin/attendance_recap', ['title' => 'Rekap Kehadiran Dosen', 'active' => 'attrecap', 'month' => $month, 'rows' => $rows, 'name' => $name, 'detail' => $detail]);
    }

    public function recap_print()
    {
        [$month, $rows] = $this->recapData();
        $this->load->view('admin/attendance_print', [
            'title' => 'Rekap Kehadiran Dosen', 'month' => $month, 'rows' => $rows, 'admin' => CbAuth::admin(),
            'signer' => mb_substr(get_str('signer'), 0, 80), 'signerTitle' => mb_substr(get_str('signer_title'), 0, 80), 'place' => mb_substr(get_str('place'), 0, 60),
        ]);
    }
}
