<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Undangan rapat (Admin Sekretariat). */
class Meetings extends Admin_Controller
{
    private function iso($v): string
    {
        $v = trim((string) $v);
        return valid_date($v) ? $v : '';
    }

    public function index()
    {
        $mm = new MeetingModel();
        if (is_post()) {
            $x = $mm->byId((int) post('id'));
            $a = post('action');
            if (! $x) {
                flash('error', 'Data rapat tidak ditemukan.');
            } elseif ($a === 'status' && isset(MeetingModel::STATUSES[post('status')])) {
                $mm->setStatus((int) $x['id'], post('status'));
                flash('success', 'Status rapat diperbarui.');
            } elseif ($a === 'delete') {
                $mm->remove((int) $x['id']);
                flash('success', 'Undangan rapat dihapus.');
            }
            $qs = post('qs');
            return go('admin/meetings' . ($qs !== '' ? '?' . ltrim($qs, '?') : ''));
        }
        $f = array('from' => $this->iso(get_str('from')), 'to' => $this->iso(get_str('to')), 'status' => get_str('status'), 'q' => get_str('q'));
        $total = $mm->count($f);
        $pg = paginate($total, 20, (int) get_str('page', '1'));
        $rows = $mm->listing($f, $pg['per'], $pg['offset']);
        return $this->page('admin/meetings', [
            'title' => 'Undangan Rapat', 'active' => 'meetings', 'rows' => $rows, 'inv' => $mm->inviteesFor(array_column($rows, 'id')),
            'total' => $total, 'pg' => $pg, 'f' => $f, 'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }

    public function detail()
    {
        $mm = new MeetingModel();
        $m = $mm->byId((int) get_str('id'));
        if (! $m) {
            flash('error', 'Data rapat tidak ditemukan.');
            return go('admin/meetings');
        }
        return $this->page('admin/meeting_detail', ['title' => 'Detail Undangan Rapat', 'active' => 'meetings', 'm' => $m, 'inv' => $mm->invitees((int) $m['id'])]);
    }

    public function form()
    {
        $mm = new MeetingModel();
        $id = (int) (is_post() ? post('id') : get_str('id'));
        $x = $id > 0 ? $mm->byId($id) : null;
        if ($id > 0 && ! $x) {
            flash('error', 'Data rapat tidak ditemukan.');
            return go('admin/meetings');
        }
        $val = $x ?: array('subject' => '', 'place' => '', 'note' => '', 'meet_date' => date('Y-m-d'), 'start_time' => '09:00', 'end_time' => '10:00', 'status' => 'terjadwal');
        $rows = $x ? $mm->invitees($id) : array();
        $errors = array();
        if (is_post()) {
            $lm = new LecturerModel();
            $v = array(
                'subject' => str_cut(trim(post('subject')), 300), 'place' => str_cut(trim(post('place')), 200), 'note' => str_cut(trim(post('note')), 300),
                'meet_date' => $this->iso(post('meet_date')), 'start_time' => substr(post('start_time'), 0, 5), 'end_time' => substr(post('end_time'), 0, 5),
                'status' => post('status', 'terjadwal'),
            );
            $inv = array();
            $seen = array();
            $rows = array();
            foreach ((array) $this->input->post('inv_id') as $lid) {
                $lid = (int) $lid;
                $l = $lid > 0 ? $lm->activeById($lid) : null;
                if ($l && ! isset($seen[$lid])) {
                    $seen[$lid] = true;
                    $inv[] = array('id' => (int) $l['id'], 'name' => $l['name']);
                    $rows[] = array('lecturer_id' => (int) $l['id'], 'lecturer_name' => $l['name']);
                }
            }
            if ($v['subject'] === '') {
                $errors[] = 'Perihal undangan wajib diisi.';
            }
            if ($v['place'] === '') {
                $errors[] = 'Tempat wajib diisi.';
            }
            if ($v['meet_date'] === '') {
                $errors[] = 'Tanggal rapat tidak valid.';
            }
            $okT = static function ($t) {
                return preg_match('/^(\d{2}):(\d{2})$/', $t, $m) && (int) $m[1] < 24 && in_array((int) $m[2], array(0, 15, 30, 45), true);
            };
            if (! $okT($v['start_time']) || ! $okT($v['end_time']) || $v['end_time'] <= $v['start_time']) {
                $errors[] = 'Jam rapat tidak valid (kelipatan 15 menit, jam selesai setelah jam mulai).';
            }
            if (! $inv) {
                $errors[] = 'Pilih minimal satu dosen yang diundang dari daftar.';
            }
            if (! isset(MeetingModel::STATUSES[$v['status']])) {
                $v['status'] = 'terjadwal';
            }
            if (! $errors && $v['status'] !== 'batal') {
                foreach ($mm->busy($inv, $v['meet_date'], $v['start_time'], $v['end_time'], $id) as $lid => $why) {
                    $nm = '';
                    foreach ($inv as $l) {
                        if ((int) $l['id'] === (int) $lid) {
                            $nm = $l['name'];
                        }
                    }
                    $errors[] = $nm . ' tidak dapat diundang: ' . $why . '.';
                }
            }
            if (! $errors) {
                $admin = CbAuth::admin();
                $newId = $mm->save($id, $v, $inv, (string) ($admin['username'] ?? ''));
                flash('success', 'Undangan rapat disimpan. Kirim pemberitahuan lewat tombol WA pada halaman detail.');
                return go('admin/meeting_detail?id=' . $newId);
            }
            $val = array_merge($val, $v);
        }
        return $this->page('admin/meeting_form', ['title' => $id > 0 ? 'Edit Undangan Rapat' : 'Buat Undangan Rapat', 'active' => 'meetings', 'val' => $val, 'id' => $id, 'errors' => $errors, 'rows' => $rows]);
    }
}
