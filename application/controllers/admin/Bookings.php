<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bookings extends Admin_Controller
{
    public function index()
    {
        $bm = new BookingModel();

        if (is_post()) {
            $id = (int) post('id');
            $action = post('action');
            $b = $bm->byId($id);
            $qs0 = post('qs');
            $back = safe_next(post('back')) ?: 'admin/bookings' . ($qs0 !== '' ? '?' . ltrim($qs0, '?') : '');
            if (! $b) {
                flash('error', 'Booking tidak ditemukan.');
            } elseif ($action === 'approve') {
                if ($bm->conflicts((int) $b['room_id'], $b['booking_date'], hm($b['start_time']), hm($b['end_time']), $id)) {
                    flash('error', 'Tidak dapat menyetujui: ruang bentrok dengan booking lain.');
                } else {
                    $bm->setStatus($id, 'approved');
                    flash('success', 'Booking ' . $b['code'] . ' disetujui.');
                }
            } elseif ($action === 'reject') {
                $bm->setStatus($id, 'rejected');
                flash('success', 'Booking ' . $b['code'] . ' ditolak.');
            } elseif ($action === 'cancel') {
                $bm->setStatus($id, 'cancelled');
                flash('success', 'Booking ' . $b['code'] . ' dibatalkan.');
            } elseif ($action === 'delete') {
                $bm->remove($id);
                flash('success', 'Booking ' . $b['code'] . ' dihapus permanen.');
            }
            return go($back);
        }

        $f = [
            'q' => get_str('q'), 'status' => get_str('status'), 'room_id' => (int) get_str('room_id'),
            'program_id' => (int) get_str('program_id'), 'semester' => (int) get_str('semester'), 'campus' => get_str('campus'),
        ];
        $from = valid_date(get_str('from')) ? get_str('from') : '';
        $to = valid_date(get_str('to')) ? get_str('to') : '';
        $rf = $from !== '' ? $from : '2000-01-01';
        $rt = $to !== '' ? $to : '2099-12-31';
        $total = $bm->countFiltered($rf, $rt, $f);
        $pg = paginate($total, 20, (int) get_str('page', '1'));

        return $this->page('admin/bookings', [
            'title' => 'Data Booking', 'active' => 'bookings', 'f' => $f, 'from' => $from, 'to' => $to, 'total' => $total, 'pg' => $pg,
            'rows' => $bm->pageFiltered($rf, $rt, $f, $pg['per'], $pg['offset']),
            'rooms' => (new RoomModel())->options(), 'programs' => (new ProgramModel())->options(),
            'curQs' => (string) (isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : ''),
        ]);
    }

    public function detail()
    {
        $b = (new BookingModel())->detail((int) get_str('id'));
        if (! $b) {
            flash('error', 'Data booking tidak ditemukan.');
            return go('admin/schedule');
        }
        return $this->page('admin/booking_detail', ['title' => 'Detail Peminjam', 'active' => 'schedule', 'b' => $b]);
    }

    public function room()
    {
        $bm = new BookingModel();
        $svc = new BookingService();
        $id = (int) (is_post() ? post('id') : get_str('id'));
        $b = $bm->byId($id);
        if (! $b || ! in_array($b['status'], ['pending', 'approved'], true)) {
            flash('error', 'Booking tidak ditemukan atau tidak dapat diubah.');
            return go('admin/bookings');
        }
        if (is_post()) {
            $r = $svc->changeRoom($id, (int) post('room_id'));
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Ruang booking ' . $b['code'] . ' diganti ke ' . $r['room'] . '.' : $r['error']);
            return go('admin/bookings');
        }
        $b = $bm->byIdWithTaruna($id) ?: $b;
        $rm = (new RoomModel())->byId((int) $b['room_id']);
        $b['room_name'] = $rm ? (string) $rm['name'] : '-';
        return $this->page('admin/booking_room', ['title' => 'Ganti Ruang', 'active' => 'bookings', 'b' => $b, 'free' => $svc->freeRoomsFor($b)]);
    }

    public function form()
    {
        $bm = new BookingModel();
        $id = (int) get_str('id');
        $booking = null;
        if ($id) {
            $booking = $bm->byIdWithTaruna($id);
            if (! $booking) {
                flash('error', 'Booking tidak ditemukan.');
                return go('admin/bookings');
            }
        }
        $errors = [];
        $val = [
            'taruna_id' => $booking['taruna_id'] ?? '', 'taruna_label' => '', 'lecturer_id' => '', 'room_id' => $booking['room_id'] ?? '',
            'date' => $booking['booking_date'] ?? get_str('date', date('Y-m-d')),
            'start' => isset($booking['start_time']) ? hm($booking['start_time']) : get_str('start', '08:00'),
            'end' => isset($booking['end_time']) ? hm($booking['end_time']) : get_str('end', '10:00'),
            'purpose' => $booking['purpose'] ?? '', 'lecturer' => $booking['lecturer_name'] ?? '', 'course' => $booking['course_name'] ?? '',
            'campus' => $booking['campus'] ?? '', 'participants' => $booking['participants'] ?? '', 'status' => $booking['status'] ?? 'approved',
            'admin_note' => $booking['admin_note'] ?? '',
        ];
        if (! $booking && get_str('room_id') !== '') {
            $val['room_id'] = (int) get_str('room_id');
        }

        if (! is_post() && $booking && $val['lecturer'] !== '') {
            $lec = (new LecturerModel())->byName($val['lecturer']);
            $val['lecturer_id'] = $lec ? (int) $lec['id'] : '';
        }

        $combined = (bool) ($booking['is_combined'] ?? false);
        $combItems = $combined ? BookingService::itemsFromLabel((string) $booking['combined_label']) : [];
        if (is_post()) {
            $combined = post('combined') === '1';
            $combItems = BookingService::combinedItems($this->input->post('combined_program'), $this->input->post('combined_semester'), $this->input->post('combined_class'));
            foreach (['taruna_id', 'lecturer_id', 'lecturer_q', 'room_id', 'date', 'start', 'end', 'purpose', 'lecturer', 'course', 'campus', 'participants', 'status', 'admin_note'] as $k) {
                $val[$k] = post($k);
            }
            $pickedLecturer = (int) $val['lecturer_id'] > 0 ? (new LecturerModel())->byId((int) $val['lecturer_id']) : null;
            if ($pickedLecturer) {
                $val['lecturer'] = $pickedLecturer['name'];
            } elseif (trim($val['lecturer_q']) === '') {
                $val['lecturer'] = '';
            } elseif ($booking && trim($val['lecturer_q']) === (string) $booking['lecturer_name']) {
                $val['lecturer'] = (string) $booking['lecturer_name']; // nama lama tetap dipertahankan
            } else {
                $val['lecturer'] = '';
                $errors[] = 'Nama dosen harus dipilih dari daftar hasil pencarian (atau kosongkan).';
            }
            if (! in_array($val['status'], ['pending', 'approved', 'rejected', 'cancelled', 'selesai'], true)) {
                $val['status'] = 'approved';
            }
            if ($booking) {
                $tid = (int) $booking['taruna_id'];
            } else {
                $t = (int) $val['taruna_id'] > 0 ? (new TarunaModel())->byId((int) $val['taruna_id']) : null;
                $tid = $t ? (int) $t['id'] : 0;
                if (! $tid) {
                    $errors[] = 'Pilih nama taruna peminjam dari daftar hasil pencarian. Belum terdaftar? Tambahkan dulu di menu Data Taruna.';
                }
            }
            if (! (new RoomModel())->byId((int) $val['room_id'])) {
                $errors[] = 'Pilih ruang kelas.';
            }
            if ($combined && ($ce = BookingService::combinedError($combItems)) !== null) {
                $errors[] = $ce;
            }
            if (! $errors) {
                $data = [
                    'taruna_id' => $tid, 'room_id' => (int) $val['room_id'], 'date' => $val['date'], 'start' => $val['start'], 'end' => $val['end'],
                    'purpose' => $val['purpose'], 'lecturer' => $val['lecturer'], 'course' => $val['course'], 'campus' => $val['campus'],
                    'participants' => (int) $val['participants'], 'status' => $val['status'], 'admin_note' => $val['admin_note'],
                    'combined' => $combined, 'combined_items' => $combItems,
                ];
                $svc = new BookingService();
                if ($booking) {
                    $res = $svc->update($id, $data);
                } elseif (! valid_date($val['date']) || ! valid_hm($val['start']) || ! valid_hm($val['end']) || minutes($val['end']) <= minutes($val['start'])) {
                    $res = ['ok' => false, 'error' => 'Tanggal atau jam tidak valid (jam selesai harus setelah jam mulai).'];
                } else {
                    $res = $svc->create($data, true);
                }
                if ($res['ok']) {
                    flash('success', $booking ? 'Booking berhasil diperbarui.' : 'Booking berhasil dibuat. Kode: ' . $res['code']);
                    return go('admin/bookings');
                }
                $errors[] = $res['error'];
            }
        }

        $pickT = (int) $val['taruna_id'] > 0 ? (new TarunaModel())->byId((int) $val['taruna_id']) : null;
        $val['taruna_label'] = $pickT ? $pickT['name'] . ' (' . $pickT['nim'] . ')' : '';
        return $this->page('admin/booking_form', [
            'title' => $booking ? 'Edit Booking ' . $booking['code'] : 'Buat Booking Manual', 'active' => 'bookings',
            'booking' => $booking, 'val' => $val, 'errors' => $errors, 'rooms' => (new RoomModel())->forAdminForm(),
            'programs' => (new ProgramModel())->active(), 'combined' => $combined, 'combItems' => $combItems,
        ]);
    }
}
