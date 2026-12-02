<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Taruna wajib melaporkan kehadiran dosen pada kelas yang sudah dimulai. */
class Attendance extends Taruna_Controller
{
    public function index()
    {
        $this->throttle(40);
        $me = CbAuth::taruna();
        $am = new AttendanceModel();
        if (is_post()) {
            $err = $am->tarunaReport((int) post('id'), (int) $me['id'], post('status'), post('note'), post('replacement_date'));
            if ($err) {
                flash('error', $err);
            } else {
                $st = post('status');
                flash('success', $st === 'hadir'
                    ? 'Terima kasih, kehadiran dosen tercatat: masuk.'
                    : 'Kehadiran dosen tercatat. Booking ditandai Selesai dan ruang kembali terbuka untuk taruna lain.');
            }
            return go('taruna/attendance');
        }
        return $this->page('taruna/attendance', [
            'title' => 'Kehadiran Dosen', 'active' => 'attendance', 'me' => $me, 'rows' => $am->tarunaPending((int) $me['id']),
            'blockDate' => $am->tarunaBlockDate((int) $me['id']), 'enabled' => AttendanceModel::required(),
        ]);
    }
}
