<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class History extends Dosen_Controller
{
    public function index()
    {
        $me = CbAuth::dosen();
        $bm = new BookingModel();
        $q = get_str('q');
        $total = $bm->teachingCount($me['name'], 'history', $q);
        $pg = paginate($total, 25, (int) get_str('page', '1'));
        return $this->page('dosen/teaching', [
            'title' => 'Riwayat Mengajar', 'active' => 'history', 'me' => $me, 'mode' => 'history', 'q' => $q, 'pg' => $pg,
            'rows' => $bm->teachingList($me['name'], 'history', $pg['per'], $pg['offset'], $q),
        ]);
    }
}
