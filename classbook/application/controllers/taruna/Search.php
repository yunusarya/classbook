<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Search extends Taruna_Controller
{
    public function index()
    {
        $me = CbAuth::taruna();
        $svc = new BookingService();
        $slots = time_slots();
        $step = slot_step();

        $date = get_str('date', BookingService::defaultDate());
        $start = get_str('start', BookingService::defaultStart($date));
        $defaultEnd = fmt_minutes(min(minutes($start) + max($step, 120), minutes(end($slots))));
        $end = get_str('end', $defaultEnd);
        $participants = max(0, min(500, (int) get_str('participants', '0')));
        $campus = get_str('campus');
        if (! in_array($campus, campus_options(), true)) {
            $campus = '';
        }
        $searched = $this->input->get('search') !== null;

        $results = [];
        $searchErrors = [];
        if ($searched) {
            $searchErrors = $svc->windowErrors($date, $start, $end, false);
            if ($campus === '') {
                $searchErrors[] = 'Pilih kampus terlebih dahulu (' . implode(' / ', campus_options()) . ').';
            }
            if (! $searchErrors) {
                $results = $svc->roomsWithAvailability($date, $start, $end, $participants, $campus);
            }
        }

        return $this->page('taruna/index', [
            'title' => 'Cari & Pesan Ruang', 'active' => 'search', 'me' => $me,
            'date' => $date, 'start' => $start, 'end' => $end, 'participants' => $participants, 'campus' => $campus,
            'searched' => $searched, 'searchErrors' => $searchErrors, 'results' => $results,
            'upcoming' => (new BookingModel())->upcomingForTaruna((int) $me['id']),
            'announcement' => trim((string) setting('announcement', '')),
            'maxDate' => date('Y-m-d', strtotime('+' . max(1, (int) setting('max_advance_days', 30)) . ' days')),
            'maxH' => (int) setting('max_duration_hours', 4),
        ]);
    }
}
