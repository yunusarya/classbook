<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Peran akun panel: admin (penuh), akademik dan rumah_tangga (lihat saja). */
class Roles
{
    const ADMIN = 'admin';
    const AKADEMIK = 'akademik';
    const RT = 'rumah_tangga';

    const STAF = 'staf';

    /** Kotak centang hak akses: kunci => [label, punya_edit]. */
    public static function features(): array
    {
        return array(
            'dashboard' => array('Dashboard Analitik', false),
            'booking'  => array('Data Booking', true),
            'schedule' => array('Jadwal Ruang', true),
            'damage'   => array('Laporan Kerusakan', true),
            'exam'     => array('Jadwal Ujian / Sidang (PPK)', true),
            'meeting'  => array('Undangan Rapat (Sekretariat)', true),
            'damagedash' => array('Dashboard Laporan Kerusakan', false),
            'loandash' => array('Dashboard Peminjaman Barang', false),
            'loan'     => array('Pinjaman Barang Rumah Tangga', true),
            'attrecap' => array('Laporan Dosen', false),
            'report'   => array('Laporan', false),
            'taruna'   => array('Data Taruna', true),
        );
    }

    /** Semua kunci hak akses sah, mis. booking_view, booking_edit. */
    public static function permKeys(): array
    {
        $k = array();
        foreach (self::features() as $f => $def) {
            $k[] = $f . '_view';
            if ($def[1]) {
                $k[] = $f . '_edit';
            }
        }
        return $k;
    }

    /** Hak akses bawaan untuk akun lama (Akademik / Rumah Tangga) yang belum diatur manual. */
    public static function preset(string $role): array
    {
        if ($role === self::AKADEMIK) {
            return array('booking_view', 'schedule_view', 'attrecap_view', 'report_view', 'taruna_view');
        }
        if ($role === self::RT) {
            return array('dashboard_view', 'booking_view', 'schedule_view', 'damage_view', 'taruna_view');
        }
        return array();
    }

    /** Tempat pinjaman yang boleh dikelola akun: admin penuh = PUSTIK + Rumah Tangga; staf = Rumah Tangga saja. */
    public static function loanOwners(?array $admin): array
    {
        return self::of($admin) === self::ADMIN ? array('pustik', 'rumah_tangga') : array('rumah_tangga');
    }

    /** Hak akses efektif sebuah akun (admin penuh = semua). Edit otomatis mencakup lihat. */
    public static function perms(?array $admin): array
    {
        $role = self::of($admin);
        if ($role === self::ADMIN) {
            return self::permKeys();
        }
        $raw = $admin['permissions'] ?? null;
        $list = ($raw === null || $raw === false) ? self::preset($role) : array_filter(explode(',', (string) $raw));
        $list = array_values(array_intersect($list, self::permKeys()));
        foreach ($list as $k) {
            if (substr($k, -5) === '_edit') {
                $list[] = substr($k, 0, -5) . '_view';
            }
        }
        return array_values(array_unique($list));
    }

    /** Bersihkan isian kotak centang dari form (edit mencakup lihat). */
    public static function cleanPerms($posted): array
    {
        $out = array();
        foreach ((array) $posted as $k) {
            if (in_array($k, self::permKeys(), true)) {
                $out[$k] = $k;
                if (substr($k, -5) === '_edit') {
                    $out[substr($k, 0, -5) . '_view'] = substr($k, 0, -5) . '_view';
                }
            }
        }
        return array_values($out);
    }

    public static function has(string $key): bool
    {
        return in_array($key, self::perms(CbAuth::admin()), true);
    }

    /** Kunci hak akses per halaman: "controller/method" => [kunci GET, kunci POST] (null = hanya admin penuh). */
    private static $pages = array(
        'dashboard/index'        => array('dashboard_view|report_view', null),
        'bookings/index'         => array('booking_view', 'booking_edit'),
        'bookings/detail'        => array('booking_view|schedule_view|dashboard_view|report_view', null),
        'bookings/room'          => array('booking_edit', 'booking_edit'),
        'bookings/form'          => array('booking_edit|schedule_edit', 'booking_edit|schedule_edit'),
        'schedule/index'         => array('schedule_view', 'schedule_edit'),
        'damage/index'           => array('damage_view', 'damage_edit'),
        'exams/index'            => array('exam_view', 'exam_edit'),
        'exams/form'             => array('exam_edit', 'exam_edit'),
        'exams/report'           => array('exam_edit', 'exam_edit'),
        'damage/dash'            => array('damagedash_view', null),
        'loans/dash'             => array('loandash_view', null),
        'exams/dash'             => array('exam_view', null),
        'meetings/index'         => array('meeting_view', 'meeting_edit'),
        'meetings/form'          => array('meeting_edit', 'meeting_edit'),
        'meetings/detail'        => array('meeting_view', null),
        'loans/index'            => array('loan_view', 'loan_edit'),
        'loans/items'            => array('loan_view', 'loan_edit'),
        'attendance/index'       => array('attrecap_view', null),
        'attendance/recap'       => array('attrecap_view', null),
        'attendance/recap_print' => array('attrecap_view', null),
        'reports/index'          => array('report_view', null),
        'reports/print_report'   => array('report_view', null),
        'taruna/index'           => array('taruna_view', 'taruna_edit'),
        'taruna/form'            => array('taruna_edit', 'taruna_edit'),
    );

    private static function anyOf(string $spec, array $have): bool
    {
        foreach (explode('|', $spec) as $k) {
            if (in_array($k, $have, true)) {
                return true;
            }
        }
        return false;
    }

    public static function permit(array $admin, string $class, string $method, bool $isGet): bool
    {
        $role = self::of($admin);
        if ($role === self::ADMIN) {
            return true;
        }
        $have = self::perms($admin);
        $k = strtolower($class) . '/' . strtolower($method);
        if ($k === 'lookup/taruna') {
            return $isGet && self::anyOf('booking_edit|schedule_edit|taruna_view', $have);
        }
        if ($k === 'lookup/lecturers') {
            return $isGet && self::anyOf('booking_edit|schedule_edit|report_view|attrecap_view|exam_edit|meeting_edit', $have);
        }
        $def = self::$pages[$k] ?? null;
        if (! $def) {
            return false;
        }
        $need = $isGet ? $def[0] : $def[1];
        return $need !== null && self::anyOf($need, $have);
    }

    public static function labels(): array
    {
        return array(self::ADMIN => 'Admin (akses penuh)', self::STAF => 'Staf (hak akses kustom)', self::AKADEMIK => 'Akademik (bawaan: lihat saja)', self::RT => 'Rumah Tangga (bawaan: lihat saja)');
    }

    public static function valid(string $r): bool
    {
        return isset(self::labels()[$r]);
    }

    public static function label(string $r): string
    {
        return self::labels()[$r] ?? $r;
    }

    public static function of(?array $admin): string
    {
        $r = (string) ($admin['role'] ?? self::ADMIN);
        return self::valid($r) ? $r : self::ADMIN;
    }

    public static function current(): string
    {
        return self::of(CbAuth::admin());
    }

    public static function canEdit(): bool
    {
        return self::current() === self::ADMIN;
    }

    /** Halaman awal setelah login: halaman pertama yang diizinkan. */
    public static function landing(string $role, ?array $admin = null): string
    {
        if ($role === self::ADMIN) {
            return 'admin';
        }
        $have = self::perms($admin ?? CbAuth::admin());
        foreach (array('dashboard_view' => 'admin', 'report_view' => 'admin', 'schedule_view' => 'admin/schedule', 'booking_view' => 'admin/bookings', 'damage_view' => 'admin/damage_reports', 'loan_view' => 'admin/loans', 'damagedash_view' => 'admin/damage_dashboard', 'loandash_view' => 'admin/loan_dashboard', 'exam_view' => 'admin/exams', 'meeting_view' => 'admin/meetings', 'attrecap_view' => 'admin/attendance_recap', 'taruna_view' => 'admin/taruna') as $k => $u) {
            if (in_array($k, $have, true)) {
                return $u;
            }
        }
        return 'admin';
    }

    /** Menu samping: daftar id menu yang tampil (null = semua). */
    public static function menu(string $role): ?array
    {
        if ($role === self::ADMIN) {
            return null;
        }
        $have = self::perms(CbAuth::admin());
        $m = array();
        foreach (array('dashboard' => 'dashboard_view', 'bookings' => 'booking_view', 'schedule' => 'schedule_view', 'damage' => 'damage_view', 'loans' => 'loan_view', 'damagedash' => 'damagedash_view', 'loandash' => 'loandash_view', 'exams' => 'exam_view', 'examdash' => 'exam_view', 'meetings' => 'meeting_view', 'attendance' => 'attrecap_view', 'attrecap' => 'attrecap_view', 'reports' => 'report_view', 'taruna' => 'taruna_view') as $id => $k) {
            if (in_array($k, $have, true) || ($id === 'dashboard' && in_array('report_view', $have, true))) {
                $m[] = $id;
            }
        }
        return $m;
    }
}
