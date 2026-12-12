<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Attendance extends Admin_Controller
{
    private function validDate(string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : date('Y-m-d');
    }

    /** Filter status yang sah: hadir | tidak_hadir | diganti | belum (selain itu = semua). */
    public static function statusFilter(string $s): string
    {
        return in_array($s, ['hadir', 'tidak_hadir', 'diganti', 'belum'], true) ? $s : '';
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
            $pf = self::statusFilter(post('filter'));
            return go('admin/attendance?date=' . $date . ($pf !== '' ? '&filter=' . $pf : ''));
        }
        $list = $am->forDate($date);
        $cnt = ['hadir' => 0, 'tidak_hadir' => 0, 'diganti' => 0, 'belum' => 0];
        foreach ($list as $r) {
            $cnt[$r['attendance'] ?: 'belum']++;
        }
        $filter = self::statusFilter(get_str('filter'));
        if ($filter !== '') {
            $list = array_values(array_filter($list, static function ($r) use ($filter) {
                return ($r['attendance'] ?: 'belum') === $filter;
            }));
        }
        return $this->page('admin/attendance', [
            'title' => 'Kehadiran Dosen', 'active' => 'attendance', 'date' => $date, 'list' => $list, 'cnt' => $cnt, 'filter' => $filter,
            'prev' => date('Y-m-d', strtotime($date . ' -1 day')), 'next' => date('Y-m-d', strtotime($date . ' +1 day')),
        ]);
    }

    /** Periode laporan: rentang tanggal (bila dua-duanya valid, maks. 370 hari) atau satu bulan. */
    private function period(): array
    {
        $f = get_str('from');
        $t = get_str('to');
        if (valid_date($f) && valid_date($t) && $f <= $t && (strtotime($t) - strtotime($f)) <= 370 * 86400) {
            $label = tgl_id($f, false) . ' s.d. ' . tgl_id($t, false);
            return [$f, $t, substr($f, 0, 7), $label, 'from=' . $f . '&to=' . $t];
        }
        $month = AttendanceModel::validMonth(get_str('month'));
        return [$month . '-01', date('Y-m-t', strtotime($month . '-01')), $month, bulan_id((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4), 'month=' . $month];
    }

    private function recapData(): array
    {
        [$from, $to, $month, $label, $qs] = $this->period();
        $am = new AttendanceModel();
        $name = mb_substr(get_str('lecturer'), 0, 120);
        $status = self::statusFilter(get_str('status'));
        if ($status !== '' && $name === '') {
            $name = '*';
        }
        $detail = $name === '*' ? $am->detailRange($from, $to, '', $status) : ($name !== '' ? $am->detailRange($from, $to, $name, $status) : []);
        $rows = $am->recapRange($from, $to);
        if ($status !== '') {
            $key = ['hadir' => 'hadir', 'tidak_hadir' => 'tidak', 'diganti' => 'diganti', 'belum' => 'belum'][$status];
            $rows = array_values(array_filter($rows, static function ($r) use ($key) {
                return (int) $r[$key] > 0;
            }));
        }
        return ['from' => $from, 'to' => $to, 'month' => $month, 'label' => $label, 'qs' => $qs, 'rows' => $rows, 'name' => $name, 'detail' => $detail, 'status' => $status];
    }

    /** Laporan dosen: rekap per dosen (bulan / rentang tanggal) + rincian riwayat mengajar. Admin dan Akademik. */
    public function recap()
    {
        $d = $this->recapData();
        if (get_str('export') === 'xls') {
            $am = new AttendanceModel();
            $all = $d['name'] === '' || $d['name'] === '*';
            $det = $all ? $am->detailRange($d['from'], $d['to'], '', $d['status']) : $d['detail'];
            $sum = array();
            foreach ($d['rows'] as $i => $r) {
                $chk = (int) $r['hadir'] + (int) $r['tidak'] + (int) $r['diganti'];
                $sum[] = array($i + 1, (string) $r['name'], (int) $r['sessions'], (int) $r['matkul'], (int) $r['hadir'], (int) $r['tidak'], (int) $r['diganti'], (int) $r['belum'], (int) $r['hari_hadir'], (float) $r['jam_hadir'], (float) $r['jam_jadwal'], $chk ? round($r['hadir'] / $chk * 100) : '');
            }
            $rin = array();
            foreach ($det as $i => $x) {
                $rin[] = array($i + 1, (string) $x['lecturer_name'], tgl_id($x['booking_date']), hm($x['start_time']) . '–' . hm($x['end_time']), (string) ($x['course_name'] ?: '-'), AttendanceModel::kelasLabel($x),
                    $x['room_name'] . ($x['campus'] ? ' (' . $x['campus'] . ')' : ''), $x['taruna_name'] . ' (' . $x['nim'] . ')', AttendanceModel::label($x['attendance']),
                    (string) ($x['attendance_note'] ?? '') . (! empty($x['replacement_date']) ? ' (pengganti: ' . tgl_pendek($x['replacement_date']) . ')' : ''));
            }
            $xml = xls_workbook(array(
                array('name' => 'Rekap Dosen', 'title' => 'Rekap Kehadiran Dosen - ' . $d['label'], 'head' => array('No', 'Dosen', 'Jadwal (kelas)', 'Mata kuliah', 'Hadir', 'Tidak hadir', 'Diganti', 'Belum dicek', 'Hari masuk', 'Jam hadir', 'Jam terjadwal', 'Kehadiran (%)'),
                    'widths' => array(30, 260, 70, 70, 55, 70, 55, 70, 65, 65, 80, 80), 'rows' => $sum),
                array('name' => 'Riwayat Mengajar', 'title' => 'Riwayat Mengajar' . ($all ? '' : ' - ' . $d['name']) . ' - ' . $d['label'], 'head' => array('No', 'Dosen', 'Tanggal', 'Jam', 'Mata kuliah', 'Kelas', 'Ruang', 'Ketua kelas', 'Kehadiran', 'Catatan'),
                    'widths' => array(30, 240, 120, 80, 200, 220, 130, 180, 90, 200), 'rows' => $rin),
            ));
            return $this->output->set_content_type('application/vnd.ms-excel', 'UTF-8')
                ->set_header('Content-Disposition: attachment; filename="laporan-dosen-' . $d['from'] . '_' . $d['to'] . '.xls"')->set_header('Cache-Control: no-store')->set_output($xml);
        }
        return $this->page('admin/attendance_recap', ['title' => 'Laporan Dosen', 'active' => 'attrecap'] + $d);
    }

    public function recap_print()
    {
        $d = $this->recapData();
        $this->load->view('admin/attendance_print', [
            'title' => 'Rekap Kehadiran Dosen', 'month' => $d['month'], 'label' => $d['label'], 'qs' => $d['qs'], 'rows' => $d['rows'], 'admin' => CbAuth::admin(),
            'from' => $d['from'], 'to' => $d['to'],
            'signer' => mb_substr(get_str('signer'), 0, 80), 'signerTitle' => mb_substr(get_str('signer_title'), 0, 80), 'place' => mb_substr(get_str('place'), 0, 60),
        ]);
    }
}
