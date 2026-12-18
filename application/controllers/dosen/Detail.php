<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Detail peminjam dari jadwal ruang (lihat saja). */
class Detail extends Dosen_Controller
{
    public function index()
    {
        $me = null;
        $b = (new BookingModel())->detail((int) get_str('id'));
        if (! $b || ! in_array($b['status'], ['pending', 'approved', 'selesai'], true)) {
            flash('error', 'Data booking tidak ditemukan.');
            return go('dosen/schedule');
        }
        return $this->page('dosen/detail', ['title' => 'Detail Peminjam', 'active' => 'schedule', 'me' => $me, 'b' => $b]);
    }
}
