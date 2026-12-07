<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Agregasi data untuk dashboard analitik & laporan. */
class Analytics
{
    public static function availableHours(string $from, string $to, int $roomCount): float
    {
        $perDay = max(0, (minutes((string) setting('close_time', '21:00')) - minutes((string) setting('open_time', '07:00'))) / 60);
        $days = 0;
        $open = open_days();
        for ($ts = strtotime($from), $end = strtotime($to); $ts <= $end; $ts = strtotime('+1 day', $ts)) {
            if (in_array((int) date('N', $ts), $open, true)) {
                $days++;
            }
        }
        return $days * $perDay * $roomCount;
    }

    public static function summarize(array $rows): array
    {
        $s = [
            'total' => count($rows), 'approved' => 0, 'pending' => 0, 'cancelled' => 0, 'rejected' => 0, 'selesai' => 0, 'hours' => 0.0,
            'by_room' => [], 'by_program' => [], 'by_semester' => [], 'by_campus' => [], 'by_day' => [], 'by_hour' => array_fill(0, 24, 0),
            'heat' => [], 'top_taruna' => [], 'by_lecturer' => [], 'participants' => 0,
        ];
        for ($d = 1; $d <= 7; $d++) {
            $s['heat'][$d] = array_fill(0, 24, 0);
        }
        foreach ($rows as $r) {
            $st = $r['status'];
            if (isset($s[$st])) {
                $s[$st]++;
            }
            if ($st !== 'approved') {
                continue;
            }
            $h = hours_between($r['start_time'], $r['end_time']);
            $s['hours'] += $h;
            $s['participants'] += (int) $r['participants'];
            $prog = $r['program_name'] ?: 'Tanpa program studi';
            $camp = ($r['campus'] ?? '') !== '' ? $r['campus'] : 'Belum dipilih';
            foreach ([['by_room', $r['room_name']], ['by_program', $prog], ['by_semester', 'Semester ' . (int) $r['semester']], ['by_campus', $camp]] as [$key, $label]) {
                if (! isset($s[$key][$label])) {
                    $s[$key][$label] = ['count' => 0, 'hours' => 0.0];
                }
                $s[$key][$label]['count']++;
                $s[$key][$label]['hours'] += $h;
            }
            $lect = trim((string) ($r['lecturer_name'] ?? ''));
            $lect = $lect !== '' ? $lect : 'Tanpa nama dosen';
            if (! isset($s['by_lecturer'][$lect])) {
                $s['by_lecturer'][$lect] = ['count' => 0, 'hours' => 0.0, 'rooms' => [], 'courses' => []];
            }
            $s['by_lecturer'][$lect]['count']++;
            $s['by_lecturer'][$lect]['hours'] += $h;
            $s['by_lecturer'][$lect]['rooms'][$r['room_name']] = true;
            if (trim((string) ($r['course_name'] ?? '')) !== '') {
                $s['by_lecturer'][$lect]['courses'][trim($r['course_name'])] = true;
            }
            $day = $r['booking_date'];
            $s['by_day'][$day] = ($s['by_day'][$day] ?? 0) + 1;
            $nim = $r['nim'];
            if (! isset($s['top_taruna'][$nim])) {
                $s['top_taruna'][$nim] = ['name' => $r['taruna_name'], 'program' => $prog, 'count' => 0, 'hours' => 0.0];
            }
            $s['top_taruna'][$nim]['count']++;
            $s['top_taruna'][$nim]['hours'] += $h;

            $dow = (int) date('N', strtotime($day));
            $startH = (int) floor(minutes(hm($r['start_time'])) / 60);
            $endH = (int) ceil(minutes(hm($r['end_time'])) / 60);
            for ($x = $startH; $x < $endH && $x < 24; $x++) {
                $s['by_hour'][$x]++;
                $s['heat'][$dow][$x]++;
            }
        }
        uasort($s['by_room'], static fn ($a, $b) => $b['hours'] <=> $a['hours']);
        uasort($s['by_program'], static fn ($a, $b) => $b['count'] <=> $a['count']);
        ksort($s['by_semester'], SORT_NATURAL);
        uasort($s['by_lecturer'], static fn ($a, $b) => $b['count'] <=> $a['count'] ?: $b['hours'] <=> $a['hours']);
        uasort($s['top_taruna'], static fn ($a, $b) => $b['count'] <=> $a['count'] ?: $b['hours'] <=> $a['hours']);
        return $s;
    }

    /** Peringkat teratas menurut jumlah booking ('count') atau jam pemakaian ('hours'). */
    public static function rank(array $items, string $by, int $n): array
    {
        $by = $by === 'hours' ? 'hours' : 'count';
        $other = $by === 'hours' ? 'count' : 'hours';
        uasort($items, static fn ($a, $b) => $b[$by] <=> $a[$by] ?: $b[$other] <=> $a[$other]);
        return array_slice($items, 0, $n, true);
    }
}
