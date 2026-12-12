<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Notifikasi WhatsApp otomatis ke dosen lewat Meta WhatsApp Cloud API (pesan template). */
class WaCloud
{
    public static function cfg(): array
    {
        return (array) get_instance()->config->item('wa_cloud');
    }

    public static function configured(): bool
    {
        $c = self::cfg();
        return (string) ($c['phone_id'] ?? '') !== '' && strlen((string) ($c['token'] ?? '')) > 20 && (string) ($c['template'] ?? '') !== '';
    }

    public static function enabled(): bool
    {
        return ! empty(self::cfg()['enabled']) && self::configured();
    }

    /** Parameter pesan: Meta melarang baris baru/tab dan >4 spasi beruntun pada parameter. */
    private static function clean(string $s, int $max = 120): string
    {
        $s = trim(preg_replace('/\s+/u', ' ', $s));
        return mb_substr($s !== '' ? $s : '-', 0, $max);
    }

    /** Kirim setelah respons ke taruna selesai (tidak menunda halaman); kegagalan tidak membatalkan booking. */
    public static function notifyBooking(int $bookingId): void
    {
        if (! self::enabled()) {
            return;
        }
        register_shutdown_function(function () use ($bookingId) {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            try {
                self::sendForBooking($bookingId, false);
            } catch (\Throwable $e) {
                log_message('error', 'wa_cloud: ' . $e->getMessage());
            }
        });
    }

    /** @return array [ok(bool), pesan(string)] */
    public static function sendForBooking(int $bookingId, bool $force): array
    {
        $log = new WaLogModel();
        $b = (new BookingModel())->forNotice($bookingId);
        if (! $b || trim((string) $b['lecturer_name']) === '') {
            return [false, 'Booking tidak memiliki nama dosen.'];
        }
        if (! $force && $log->alreadySent($bookingId)) {
            return [true, 'Sudah pernah terkirim.'];
        }
        $lec = (new LecturerModel())->byName((string) $b['lecturer_name']);
        $to = $lec ? preg_replace('/\D/', '', (string) $lec['whatsapp']) : '';
        if ($to === '') {
            $log->add($bookingId, $b['lecturer_name'], null, 'skip', null, null, $lec ? 'Nomor HP dosen belum diisi.' : 'Nama dosen tidak ada di daftar dosen.');
            return [false, 'Nomor HP dosen belum diisi.'];
        }
        $room = $b['room_name'] . ($b['campus'] ? ' (' . $b['campus'] . ')' : '');
        $params = array(
            self::clean($b['lecturer_name']), self::clean((string) $b['course_name'], 150), self::clean($room),
            self::clean(tgl_id($b['booking_date'])), self::clean(hm($b['start_time']) . '–' . hm($b['end_time'])),
            self::clean($b['taruna_name']), self::clean($b['nim'], 30),
        );
        $r = self::sendTemplate($to, $params);
        $log->add($bookingId, $b['lecturer_name'], $to, $r['ok'] ? 'sent' : 'failed', $r['http'], $r['id'], $r['detail']);
        return [$r['ok'], $r['ok'] ? 'Terkirim.' : $r['detail']];
    }

    /** @return array ok, http, id, detail */
    public static function sendTemplate(string $to, array $params, ?string $template = null): array
    {
        $c = self::cfg();
        $ver = preg_match('/^v\d+\.\d+$/', (string) ($c['api_version'] ?? '')) ? $c['api_version'] : 'v21.0';
        $base = rtrim((string) ($c['api_base'] ?? 'https://graph.facebook.com'), '/');
        $url = $base . '/' . $ver . '/' . rawurlencode((string) $c['phone_id']) . '/messages';
        $body = array(
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => array(
                'name' => $template !== null ? $template : (string) $c['template'],
                'language' => array('code' => (string) ($c['lang'] ?? 'id')),
                'components' => array(array('type' => 'body', 'parameters' => array_map(function ($p) {
                    return array('type' => 'text', 'text' => (string) $p);
                }, $params))),
            ),
        );
        if (! function_exists('curl_init')) {
            return array('ok' => false, 'http' => null, 'id' => null, 'detail' => 'Ekstensi cURL PHP tidak aktif di server.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $c['token'], 'Content-Type: application/json'),
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        ));
        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            return array('ok' => false, 'http' => null, 'id' => null, 'detail' => 'Koneksi gagal: ' . $err);
        }
        $j = json_decode((string) $resp, true);
        $id = $j['messages'][0]['id'] ?? null;
        if ($http >= 200 && $http < 300 && $id) {
            return array('ok' => true, 'http' => $http, 'id' => $id, 'detail' => 'OK');
        }
        $msg = $j['error']['message'] ?? mb_substr((string) $resp, 0, 200);
        $code = isset($j['error']['code']) ? ' (kode ' . $j['error']['code'] . ')' : '';
        return array('ok' => false, 'http' => $http, 'id' => null, 'detail' => mb_substr($msg . $code, 0, 480));
    }

    /** Nama template reset password (kosong = fitur reset lewat WA nonaktif). */
    public static function resetTemplate(): string
    {
        $c = self::cfg();
        return array_key_exists('reset_template', $c) ? trim((string) $c['reset_template']) : 'classbook_reset_password';
    }

    public static function resetEnabled(): bool
    {
        return self::enabled() && self::resetTemplate() !== '';
    }

    /** Kirim tautan reset password ke WA taruna. @return array ok, detail */
    public static function sendReset(string $to, string $name, string $link, string $nim): array
    {
        $log = new WaLogModel();
        $r = self::sendTemplate($to, array(self::clean($name), self::clean($link, 250)), self::resetTemplate());
        $log->add(null, 'Reset password ' . $nim, $to, $r['ok'] ? 'sent' : 'failed', $r['http'], $r['id'], $r['detail']);
        return array($r['ok'], $r['detail']);
    }
}
