<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Teaching extends Dosen_Controller
{
    public function index()
    {
        $me = CbAuth::dosen();
        $bm = new BookingModel();
        $q = get_str('q');
        $total = $bm->teachingCount($me['name'], 'upcoming', $q);
        $pg = paginate($total, 25, (int) get_str('page', '1'));
        return $this->page('dosen/teaching', [
            'title' => 'Jadwal Mengajar', 'active' => 'teaching', 'me' => $me, 'mode' => 'upcoming', 'q' => $q, 'pg' => $pg,
            'rows' => $bm->teachingList($me['name'], 'upcoming', $pg['per'], $pg['offset'], $q),
        ]);
    }
}
