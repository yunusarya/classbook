<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Dosen_Controller
{
    public function index()
    {
        $me = CbAuth::dosen();
        $bm = new BookingModel();
        return $this->page('dosen/dashboard', [
            'title' => 'Beranda Dosen', 'active' => 'home', 'me' => $me,
            'nUpcoming' => $bm->teachingCount($me['name'], 'upcoming'), 'nHistory' => $bm->teachingCount($me['name'], 'history'),
            'next' => $bm->teachingList($me['name'], 'upcoming', 5, 0),
        ]);
    }
}
