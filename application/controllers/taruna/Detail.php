<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Detail peminjam dari jadwal ruang (lihat saja). */
class Detail extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $b = (new BookingModel())->detail((int) get_str('id'));
        if (! $b || ! in_array($b['status'], ['pending', 'approved', 'selesai'], true)) {
            flash('error', 'Data booking tidak ditemukan.');
            return go('taruna/schedule');
        }
        return $this->page('taruna/detail', ['title' => 'Detail Peminjam', 'active' => 'schedule', 'me' => $me, 'b' => $b]);
    }
}
