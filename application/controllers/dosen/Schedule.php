<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Jadwal seluruh ruang (lihat saja) + pencarian. */
class Schedule extends Dosen_Controller
{
    public function index()
    {
        $date = get_str('date', date('Y-m-d'));
        if (! valid_date($date)) {
            $date = date('Y-m-d');
        }
        $q = get_str('q');
        $found = $q !== '' ? (new BookingModel())->searchSchedule($q) : null;
        $list = (new BookingModel())->activeOnDate($date);
        return $this->page('dosen/schedule', [
            'title' => 'Jadwal Ruang', 'active' => 'schedule', 'date' => $date,
            'prev' => date('Y-m-d', strtotime($date . ' -1 day')), 'next' => date('Y-m-d', strtotime($date . ' +1 day')),
            'q' => $q, 'found' => $found, 'list' => $list, 'grid' => schedule_grid_html(array_merge((new RoomModel())->activeList(), exam_grid_rooms()), array_merge($list, exam_grid_items($date)), true, false, 'dosen'),
        ]);
    }
}
