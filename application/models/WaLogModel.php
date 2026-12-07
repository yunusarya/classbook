<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class WaLogModel extends AppModel
{
    public function add(?int $bookingId, ?string $lecturer, ?string $to, string $status, ?int $http, ?string $mid, ?string $detail): void
    {
        $this->exec(
            'INSERT INTO cb_wa_log (created_at, booking_id, lecturer_name, to_number, status, http_code, message_id, detail) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [now_dt(), $bookingId, $lecturer, $to, $status, $http, $mid, $detail !== null ? mb_substr($detail, 0, 500) : null]
        );
    }

    public function alreadySent(int $bookingId): bool
    {
        return (bool) $this->val("SELECT id FROM cb_wa_log WHERE booking_id = ? AND status = 'sent' LIMIT 1", [$bookingId]);
    }

    public function recent(int $limit = 50): array
    {
        return $this->rows('SELECT * FROM cb_wa_log ORDER BY id DESC LIMIT ' . (int) $limit);
    }

    public function counts(): array
    {
        $r = $this->rows("SELECT status, COUNT(*) n FROM cb_wa_log WHERE created_at >= (NOW() - INTERVAL 30 DAY) GROUP BY status");
        $o = array('sent' => 0, 'failed' => 0, 'skip' => 0);
        foreach ($r as $x) {
            $o[$x['status']] = (int) $x['n'];
        }
        return $o;
    }
}
