<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Jadwal ujian / sidang (PPK): daftar, input/edit, dan dashboard analitik. */
class Exams extends Admin_Controller
{
    private function iso($v): string
    {
        $v = trim((string) $v);
        return valid_date($v) ? $v : '';
    }

    public function index()
    {
        $em = new ExamModel();
        if (is_post()) {
            $x = $em->byId((int) post('id'));
            $a = post('action');
            if (! $x) {
                flash('error', 'Data ujian tidak ditemukan.');
            } elseif ($a === 'status' && isset(ExamModel::STATUSES[post('status')])) {
                $em->setStatus((int) $x['id'], post('status'));
                flash('success', 'Status ujian ' . $x['student_name'] . ' diperbarui.');
            } elseif ($a === 'delete') {
                $em->remove((int) $x['id']);
                flash('success', 'Jadwal ujian dihapus.');
            }
            $qs = post('qs');
            return go('admin/exams' . ($qs !== '' ? '?' . ltrim($qs, '?') : ''));
        }
        $f = array(
            'from' => $this->iso(get_str('from')), 'to' => $this->iso(get_str('to')), 'program' => (int) get_str('program'),
            'room' => (int) get_str('room'), 'status' => get_str('status'), 'q' => get_str('q'),
        );
        $total = $em->count($f);
        $pg = paginate($total, 20, (int) get_str('page', '1'));
        return $this->page('admin/exams', [
            'title' => 'Jadwal Ujian', 'active' => 'exams', 'rows' => $em->listing($f, $pg['per'], $pg['offset']), 'total' => $total, 'pg' => $pg, 'f' => $f,
            'programs' => (new ProgramModel())->active(), 'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }

    public function form()
    {
        $em = new ExamModel();
        $id = (int) (is_post() ? post('id') : get_str('id'));
        $x = $id > 0 ? $em->byId($id) : null;
        if ($id > 0 && ! $x) {
            flash('error', 'Data ujian tidak ditemukan.');
            return go('admin/exams');
        }
        $val = $x ?: array('student_name' => '', 'nim' => '', 'student_wa' => '', 'program_id' => '', 'title' => '', 'room' => 1,
            'exam_date' => get_str('date') !== '' && valid_date(get_str('date')) ? get_str('date') : date('Y-m-d'), 'start_time' => '09:00', 'end_time' => '10:00',
            'ex1_id' => '', 'ex1_name' => '', 'ex2_id' => '', 'ex2_name' => '', 'ex3_id' => '', 'ex3_name' => '', 'status' => 'terjadwal');
        $errors = array();
        $programs = (new ProgramModel())->active();
        if (is_post()) {
            $lm = new LecturerModel();
            $v = array(
                'student_name' => str_cut(trim(post('student_name')), 120), 'nim' => str_cut(preg_replace('/\s+/', '', post('nim')), 30),
                'student_wa' => normalize_wa(post('student_wa')), 'title' => str_cut(trim(post('title')), 400),
                'room' => (int) post('room'), 'exam_date' => $this->iso(post('exam_date')),
                'start_time' => substr(post('start_time'), 0, 5), 'end_time' => substr(post('end_time'), 0, 5), 'status' => post('status', 'terjadwal'),
                'program_id' => (int) post('program_id') ?: null, 'program_name' => null,
            );
            foreach (array(1, 2, 3) as $n) {
                $lid = (int) post('ex' . $n . '_id');
                $l = $lid > 0 ? $lm->activeById($lid) : null;
                $v['ex' . $n . '_id'] = $l ? (int) $l['id'] : null;
                $v['ex' . $n . '_name'] = $l ? $l['name'] : null;
            }
            if ($v['student_name'] === '') {
                $errors[] = 'Nama mahasiswa wajib diisi.';
            }
            if ($v['nim'] === '') {
                $errors[] = 'NIM wajib diisi.';
            }
            $pn = $v['program_id'] ? (new ProgramModel())->programName((int) $v['program_id']) : '';
            if ($pn === '') {
                $errors[] = 'Pilih program studi.';
            } else {
                $v['program_name'] = $pn;
            }
            if ($v['title'] === '') {
                $errors[] = 'Judul wajib diisi.';
            }
            if (! isset(ExamModel::ROOMS[$v['room']])) {
                $errors[] = 'Pilih ruang ujian.';
            }
            if ($v['exam_date'] === '') {
                $errors[] = 'Tanggal ujian tidak valid.';
            }
            $okT = static function ($t) {
                return preg_match('/^(\d{2}):(\d{2})$/', $t, $m) && (int) $m[1] < 24 && in_array((int) $m[2], array(0, 15, 30, 45), true);
            };
            if (! $okT($v['start_time']) || ! $okT($v['end_time']) || $v['end_time'] <= $v['start_time']) {
                $errors[] = 'Jam ujian tidak valid (kelipatan 15 menit, jam selesai setelah jam mulai).';
            }
            if (! $v['ex1_id'] || ! $v['ex2_id'] || ! $v['ex3_id']) {
                $errors[] = 'Dosen Penguji 1, 2, dan 3 wajib dipilih dari daftar dosen.';
            }
            $ids = array_filter(array($v['ex1_id'], $v['ex2_id'], $v['ex3_id']));
            if (count($ids) !== count(array_unique($ids))) {
                $errors[] = 'Dosen penguji tidak boleh sama.';
            }
            if (! isset(ExamModel::STATUSES[$v['status']])) {
                $v['status'] = 'terjadwal';
            }
            if ($v['student_wa'] === '' && $v['nim'] !== '') {
                $t = (new TarunaModel())->byNim($v['nim']);
                if ($t && ! empty($t['whatsapp'])) {
                    $v['student_wa'] = (string) $t['whatsapp'];
                }
            }
            if (! $errors && $v['status'] !== 'batal') {
                $busy = $em->roomBusy($v['room'], $v['exam_date'], $v['start_time'], $v['end_time'], $id);
                if ($busy) {
                    $errors[] = ExamModel::ROOMS[$v['room']] . ' sudah dipakai ' . $busy['student_name'] . ' pukul ' . hm($busy['start_time']) . '–' . hm($busy['end_time']) . ' pada tanggal tersebut.';
                }
                $eb = $em->examinerBusy($ids, $v['exam_date'], $v['start_time'], $v['end_time'], $id);
                if ($eb) {
                    $errors[] = 'Ada dosen penguji yang sudah terjadwal menguji ' . $eb['student_name'] . ' pukul ' . hm($eb['start_time']) . '–' . hm($eb['end_time']) . ' pada tanggal tersebut.';
                }
            }
            if (! $errors) {
                $admin = CbAuth::admin();
                $newId = $em->save($id, $v, (string) ($admin['username'] ?? ''));
                flash('success', 'Jadwal ujian ' . $v['student_name'] . ' disimpan. Kirim pemberitahuan lewat ikon WhatsApp.');
                return go('admin/exams');
            }
            $val = array_merge($val, $v);
        }
        return $this->page('admin/exam_form', ['title' => $id > 0 ? 'Edit Jadwal Ujian' : 'Tambah Jadwal Ujian', 'active' => 'exams', 'val' => $val, 'id' => $id, 'errors' => $errors, 'programs' => $programs]);
    }

    /** PPK melaporkan kerusakan ruang ujian ke Rumah Tangga (masuk daftar Laporan Kerusakan). */
    public function report()
    {
        $dm = new DamageReportModel();
        $room = (int) (is_post() ? post('room') : get_str('room'));
        $examId = (int) (is_post() ? post('exam_id') : get_str('exam'));
        if ($room === 0 && $examId > 0 && ($x = (new ExamModel())->byId($examId))) {
            $room = (int) $x['room'];
        }
        $picked = array();
        $errors = array();
        if (is_post()) {
            foreach ((array) $this->input->post('issue') as $k) {
                if (isset(DamageReportModel::CHOICES[(int) $k])) {
                    $picked[(int) $k] = DamageReportModel::CHOICES[(int) $k];
                }
            }
            $extra = str_cut(trim(post('extra')), 200);
            if (! isset(ExamModel::ROOMS[$room])) {
                $errors[] = 'Pilih ruang ujian.';
            }
            if (! $picked && $extra === '') {
                $errors[] = 'Centang minimal satu masalah atau isi keterangan lain.';
            }
            if (! $errors) {
                $admin = CbAuth::admin();
                $who = 'PPK' . (! empty($admin['name']) ? ' (' . $admin['name'] . ')' : '');
                $labels = $picked;
                if ($extra !== '') {
                    $labels[] = $extra;
                }
                $sent = 0;
                foreach ($labels as $label) {
                    if ($dm->openExamDuplicate($room, $label)) {
                        continue;
                    }
                    $dm->createExam($room, $examId > 0 ? $examId : null, $who, str_cut($label, 100), 'Dilaporkan PPK setelah ujian');
                    $sent++;
                }
                flash($sent ? 'success' : 'error', $sent ? $sent . ' laporan kerusakan ' . ExamModel::ROOMS[$room] . ' terkirim ke Rumah Tangga.' : 'Semua masalah itu sudah dilaporkan dan masih diproses.');
                return go('admin/exam_report');
            }
        }
        return $this->page('admin/exam_report', ['title' => 'Lapor Kerusakan Ruang Ujian', 'active' => 'exams', 'room' => $room, 'examId' => $examId, 'choices' => DamageReportModel::CHOICES, 'picked' => array_keys($picked), 'errors' => $errors, 'mine' => $dm->examReports()]);
    }

    public function dash()
    {
        $range = (int) get_str('range', '90');
        $range = in_array($range, array(30, 90, 365, 0), true) ? $range : 90;
        $em = new ExamModel();
        return $this->page('admin/exam_dashboard', [
            'title' => 'Dashboard Ujian', 'active' => 'examdash', 'range' => $range,
            's' => $em->stats($range > 0 ? date('Y-m-d', strtotime('-' . $range . ' days')) : ''),
        ]);
    }
}
