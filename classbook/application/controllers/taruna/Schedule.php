<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Schedule extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $date = get_str('date', date('Y-m-d'));
        if (! valid_date($date)) {
            $date = date('Y-m-d');
        }
        $list = (new BookingModel())->activeOnDate($date);
        return $this->page('taruna/schedule', [
            'title' => 'Jadwal Ruang', 'active' => 'schedule', 'me' => $me, 'date' => $date,
            'prev' => date('Y-m-d', strtotime($date . ' -1 day')), 'next' => date('Y-m-d', strtotime($date . ' +1 day')),
            'list' => $list, 'grid' => schedule_grid_html((new RoomModel())->activeList(), $list, true, false),
        ]);
    }
}
