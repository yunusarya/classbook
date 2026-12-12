<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Token reset password taruna (disimpan sebagai hash SHA-256, sekali pakai, berlaku 30 menit). */
class PasswordResetModel extends AppModel
{
    const TTL_MINUTES = 30;
    const MAX_PER_DAY = 3;
    const COOLDOWN_MINUTES = 2;

    /** True bila permintaan baru boleh dibuat (batas harian dan jeda antar-permintaan). */
    public function canRequest(int $tarunaId): bool
    {
        $day = (int) $this->val('SELECT COUNT(*) FROM cb_password_resets WHERE taruna_id = ? AND created_at >= ?', [$tarunaId, date('Y-m-d H:i:s', time() - 86400)]);
        $recent = (int) $this->val('SELECT COUNT(*) FROM cb_password_resets WHERE taruna_id = ? AND created_at >= ?', [$tarunaId, date('Y-m-d H:i:s', time() - self::COOLDOWN_MINUTES * 60)]);
        return $day < self::MAX_PER_DAY && $recent === 0;
    }

    /** Buat token baru; token lama yang belum dipakai dibatalkan. Mengembalikan token polos (hanya untuk dikirim). */
    public function create(int $tarunaId, string $ip): string
    {
        $this->exec('UPDATE cb_password_resets SET used_at = ? WHERE taruna_id = ? AND used_at IS NULL', [now_dt(), $tarunaId]);
        $token = bin2hex(random_bytes(32));
        $this->exec(
            'INSERT INTO cb_password_resets (taruna_id, token_hash, created_at, expires_at, ip) VALUES (?, ?, ?, ?, ?)',
            [$tarunaId, hash('sha256', $token), now_dt(), date('Y-m-d H:i:s', time() + self::TTL_MINUTES * 60), mb_substr($ip, 0, 45)]
        );
        return $token;
    }

    /** Baris token yang masih berlaku (belum dipakai, belum kedaluwarsa), atau null. */
    public function valid(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->row('SELECT * FROM cb_password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now_dt()]);
    }

    public function consume(int $tarunaId): void
    {
        $this->exec('UPDATE cb_password_resets SET used_at = ? WHERE taruna_id = ? AND used_at IS NULL', [now_dt(), $tarunaId]);
    }
}
