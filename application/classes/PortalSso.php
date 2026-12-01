<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Masuk admin ClassBook lewat tiket bertanda tangan (HMAC-SHA256) dari portal (login di /administrasi). */
class PortalSso
{
    private static function cfg(): array
    {
        return (array) get_instance()->config->item('portal_sso');
    }

    /** SSO aktif bila rahasia bersama sudah diisi (>= 32 karakter, bukan teks contoh). */
    public static function enabled(): bool
    {
        $s = (string) (self::cfg()['secret'] ?? '');
        return strlen($s) >= 32 && stripos($s, 'GANTI') === false;
    }

    public static function loginUrl(): string
    {
        return (string) (self::cfg()['login_url'] ?? '');
    }

    public static function logoutUrl(): string
    {
        $u = (string) (self::cfg()['logout_url'] ?? '');
        return $u !== '' ? $u : self::loginUrl();
    }

    /** @return array|string data tiket bila sah; pesan galat (string) bila tidak */
    public static function verify(string $token)
    {
        $c = self::cfg();
        $parts = explode('.', $token);
        if (count($parts) !== 2 || ! preg_match('/^[A-Za-z0-9_-]+$/', $parts[0]) || ! preg_match('/^[a-f0-9]{64}$/', $parts[1])) {
            return 'Tiket masuk tidak valid.';
        }
        if (! hash_equals(hash_hmac('sha256', $parts[0], (string) $c['secret']), $parts[1])) {
            return 'Tiket masuk tidak valid.';
        }
        $b64 = strtr($parts[0], '-_', '+/');
        $json = base64_decode($b64 . str_repeat('=', (4 - strlen($b64) % 4) % 4), true);
        $d = is_string($json) ? json_decode($json, true) : null;
        if (! is_array($d)) {
            return 'Tiket masuk rusak.';
        }
        $now = time();
        $iat = (int) ($d['iat'] ?? 0);
        $exp = (int) ($d['exp'] ?? 0);
        if ((int) ($d['v'] ?? 0) !== 1 || $exp < $now || $iat > $now + 60 || ($exp - $iat) > 300) {
            return 'Tiket masuk kedaluwarsa. Silakan masuk lagi dari portal.';
        }
        $levels = array_map('intval', (array) ($c['levels'] ?? array(69, 91)));
        if (! in_array((int) ($d['lv'] ?? 0), $levels, true)) {
            return 'Akun ini tidak memiliki akses ke ClassBook.';
        }
        if (! preg_match('/^[A-Za-z0-9_.@-]{1,40}$/', (string) ($d['u'] ?? '')) || ! preg_match('/^[a-f0-9]{32}$/', (string) ($d['jti'] ?? ''))) {
            return 'Tiket masuk tidak valid.';
        }
        $dir = WRITEPATH . 'cache/sso/';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (! is_dir($dir) || ! is_writable($dir)) {
            return 'Folder writable/cache tidak dapat ditulis oleh server.';
        }
        foreach ((glob($dir . '*') ?: array()) as $f) { // bersihkan tiket lama
            if (is_file($f) && filemtime($f) < $now - 900) {
                @unlink($f);
            }
        }
        $h = @fopen($dir . $d['jti'], 'x'); // sekali pakai: gagal bila sudah ada
        if ($h === false) {
            return 'Tiket masuk sudah pernah dipakai. Silakan masuk lagi dari portal.';
        }
        fclose($h);
        return $d;
    }
}
