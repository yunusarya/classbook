<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Book extends Taruna_Controller
{
    public function form()
    {
        $this->throttle(30);
        $me = CbAuth::taruna();
        $svc = new BookingService();
        $isPost = is_post();
        $src = static fn (string $k): string => $isPost ? post($k) : get_str($k);

        $roomId = (int) $src('room');
        $date = $src('date');
        $start = $src('start');
        $end = $src('end');
        $participants = (int) $src('participants');
        $room = (new RoomModel())->activeById($roomId);

        // Tahan booking bila ada kelas sebelumnya yang kehadiran dosennya belum dilaporkan.
        $blockDate = (new AttendanceModel())->tarunaBlockDate((int) $me['id']);
        if ($blockDate !== null && $date > $blockDate) {
            flash('error', 'Booking baru ditahan: isi dulu laporan kehadiran dosen untuk kelas sebelumnya (' . tgl_id($blockDate, false) . ').');
            return go('taruna/attendance');
        }

        $back = url('taruna') . '?' . http_build_query(['search' => 1, 'campus' => $src('campus'), 'date' => $date, 'start' => $start, 'end' => $end]);
        if (! $room) {
            flash('error', 'Ruang kelas tidak ditemukan.');
            return go('taruna');
        }

        $errors = $svc->windowErrors($date, $start, $end, false);
        if (! $errors && (new BookingModel())->conflicts($roomId, $date, $start, $end)) {
            $errors[] = 'Ruang ' . $room['name'] . ' sudah dipesan pada jam tersebut.';
        }
        if ($errors && ! $isPost) {
            flash('error', implode(' ', $errors));
            return go($back);
        }

        $roomCampus = (string) ($room['campus'] ?? '');
        $campusFixed = $roomCampus !== '';
        $campus = $campusFixed ? $roomCampus : $src('campus');
        if ($campus !== '' && ! in_array($campus, campus_options(), true)) {
            $campus = '';
        }
        $purpose = post('purpose');
        $lecturerId = (int) post('lecturer_id');
        $lecturer = '';
        if ($isPost || $lecturerId) {
            $lrow = $lecturerId ? (new LecturerModel())->activeById($lecturerId) : null;
            $lecturer = $lrow ? $lrow['name'] : '';
        }
        $course = post('course');
        $combined = $isPost ? post('combined') === '1' : false;
        $combProg = (int) post('combined_program');
        $combSem = (int) post('combined_semester');
        $combClass = strtoupper(post('combined_class'));
        $formErrors = [];

        if ($isPost) {
            if (! $errors) {
                if ($lecturer === '') {
                    $formErrors[] = 'Pilih nama dosen dari daftar pencarian.';
                }
                if (str_length($course) < 3) {
                    $formErrors[] = 'Mata kuliah wajib diisi (minimal 3 karakter).';
                } elseif (str_length($course) > 150) {
                    $formErrors[] = 'Mata kuliah terlalu panjang (maks. 150 karakter).';
                }
                if (! in_array($campus, campus_options(), true)) {
                    $formErrors[] = 'Pilih kampus (' . implode(' / ', campus_options()) . ').';
                }
                if (str_length($purpose) < 3) {
                    $formErrors[] = 'Keperluan peminjaman wajib diisi (minimal 3 karakter).';
                } elseif (str_length($purpose) > 250) {
                    $formErrors[] = 'Keperluan terlalu panjang (maks. 250 karakter).';
                }
                if ($combined && (! (new ProgramModel())->activeExists($combProg) || ! in_array($combSem, semester_options(), true) || ! class_group_valid($combClass))) {
                    $formErrors[] = 'Kelas gabungan: pilih Program Studi, Semester, dan Kelas (A–G).';
                }
                if (! $formErrors) {
                    $res = $svc->create([
                        'taruna_id' => $me['id'], 'room_id' => $roomId, 'date' => $date, 'start' => $start, 'end' => $end,
                        'purpose' => $purpose, 'lecturer' => $lecturer, 'course' => $course, 'campus' => $campus, 'participants' => $participants,
                        'combined' => $combined, 'combined_program' => $combProg, 'combined_semester' => $combSem, 'combined_class' => $combClass,
                    ], false);
                    if ($res['ok']) {
                        flash('success', $res['status'] === 'approved' ? 'Booking berhasil! Ruang sudah dipesan untuk Anda.' : 'Booking terkirim dan menunggu persetujuan admin.');
                        return go('taruna/ticket/' . $res['code']);
                    }
                    $formErrors[] = $res['error'];
                }
            } else {
                $formErrors = $errors;
            }
        }

        $fm = new FieldModel();
        return $this->page('taruna/book', [
            'title' => 'Konfirmasi Booking', 'active' => 'search', 'me' => $me, 'room' => $room, 'roomId' => $roomId,
            'date' => $date, 'start' => $start, 'end' => $end, 'participants' => $participants, 'campus' => $campus, 'campusFixed' => $campusFixed,
            'purpose' => $purpose, 'lecturer' => $lecturer, 'lecturerId' => $lecturer !== '' ? $lecturerId : 0, 'course' => $course, 'formErrors' => $formErrors, 'back' => $back,
            'combined' => $combined, 'combProg' => $combProg, 'combSem' => $combSem, 'combClass' => $combClass, 'programs' => (new ProgramModel())->active(),
            'fields' => $fm->fields(), 'fv' => $fm->valuesFor((int) $me['id']), 'dur' => hours_between($start, $end),
        ]);
    }
}
