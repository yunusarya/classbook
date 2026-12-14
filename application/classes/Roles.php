<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Peran akun panel: admin (penuh), akademik dan rumah_tangga (lihat saja). */
class Roles
{
    const ADMIN = 'admin';
    const AKADEMIK = 'akademik';
    const RT = 'rumah_tangga';

    /** Halaman yang boleh dibuka (GET) oleh peran lihat-saja: "controller/method" => peran. */
    private static $view = array(
        'dashboard/index'         => array(self::AKADEMIK),
        'schedule/index'          => array(self::AKADEMIK, self::RT),
        'attendance/index'        => array(self::AKADEMIK),
        'attendance/recap'        => array(self::AKADEMIK),
        'attendance/recap_print'  => array(self::AKADEMIK),
        'reports/index'           => array(self::AKADEMIK),
        'lookup/lecturers'        => array(self::AKADEMIK),
        'reports/print_report'    => array(self::AKADEMIK),
        'taruna/index'            => array(self::AKADEMIK, self::RT),
        'damage/index'            => array(self::RT),
    );

    public static function labels(): array
    {
        return array(self::ADMIN => 'Admin (akses penuh)', self::AKADEMIK => 'Akademik (lihat saja)', self::RT => 'Rumah Tangga (lihat saja)');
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

    public static function allows(string $role, string $class, string $method): bool
    {
        if ($role === self::ADMIN) {
            return true;
        }
        $k = strtolower($class) . '/' . strtolower($method);
        return in_array($role, self::$view[$k] ?? array(), true);
    }

    /** Halaman awal setelah login. */
    public static function landing(string $role): string
    {
        return $role === self::RT ? 'admin/schedule' : 'admin';
    }

    /** Menu samping menurut peran: daftar id menu yang tampil (null = semua). */
    public static function menu(string $role): ?array
    {
        if ($role === self::AKADEMIK) {
            return array('dashboard', 'schedule', 'attendance', 'attrecap', 'reports', 'taruna');
        }
        if ($role === self::RT) {
            return array('schedule', 'damage', 'taruna');
        }
        return null;
    }
}
