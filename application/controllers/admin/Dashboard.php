<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Admin_Controller
{
    public function index()
    {
        $range = (int) get_str('range', '30');
        if (! in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }
        $sort = get_str('sort') === 'hours' ? 'hours' : 'count';
        $today = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($range - 1) . ' days'));
        $bm = new BookingModel();

        $rows = $bm->rowsBetween($from, $today);
        $sum = Analytics::summarize($rows);
        $roomCount = (new RoomModel())->countActive();
        $avail = Analytics::availableHours($from, $today, $roomCount);
        $util = $avail > 0 ? min(100, $sum['hours'] / $avail * 100) : 0;

        $days = fill_days($from, $today, $sum['by_day']);
        $dayLabels = array_map(static fn ($d) => date('d/m', strtotime($d)), array_keys($days));
        $openH = (int) floor(minutes((string) setting('open_time', '07:00')) / 60);
        $closeH = (int) ceil(minutes((string) setting('close_time', '21:00')) / 60);
        $hourLabels = [];
        $hourVals = [];
        for ($h = $openH; $h < $closeH; $h++) {
            $hourLabels[] = sprintf('%02d:00', $h);
            $hourVals[] = $sum['by_hour'][$h];
        }
        $heatMax = 0;
        foreach ($sum['heat'] as $r) {
            $heatMax = max($heatMax, max($r));
        }

        return $this->page('admin/dashboard', [
            'title' => 'Dashboard', 'active' => 'dashboard', 'charts' => true, 'admin' => CbAuth::admin(),
            'range' => $range, 'sort' => $sort, 'rankRooms' => Analytics::rank($sum['by_room'], $sort, 10), 'rankLect' => Analytics::rank($sum['by_lecturer'], $sort, 10), 'rankTaruna' => Analytics::rank($sum['top_taruna'], $sort, 10), 'today' => $today, 'sum' => $sum, 'roomCount' => $roomCount, 'avail' => $avail, 'util' => $util,
            'todayCount' => $bm->countOnDate($today), 'pendingCount' => $bm->pendingCount($today), 'damageNew' => (new DamageReportModel())->newCount(),
            'tarunaCount' => (new TarunaModel())->countActive(), 'upcomingCount' => $bm->upcomingCount(),
            'todayList' => $bm->activeOnDate($today), 'pendingList' => $bm->pendingList($today),
            'days' => $days, 'dayLabels' => $dayLabels,
            'roomLabels' => array_keys($sum['by_room']), 'roomHours' => array_map(static fn ($x) => round($x['hours'], 1), array_values($sum['by_room'])),
            'progLabels' => array_keys($sum['by_program']), 'progCounts' => array_map(static fn ($x) => $x['count'], array_values($sum['by_program'])),
            'openH' => $openH, 'closeH' => $closeH, 'hourLabels' => $hourLabels, 'hourVals' => $hourVals, 'heatMax' => $heatMax,
        ]);
    }
}
