<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class LoginAttemptModel extends AppModel
{

    public function blocked(string $ident, string $ip): bool
    {
        $since = date('Y-m-d H:i:s', time() - 15 * 60);
        $byIdent = (int) $this->val('SELECT COUNT(*) FROM cb_login_attempts WHERE ident = ? AND created_at >= ?', [$ident, $since]);
        $byIp = (int) $this->val('SELECT COUNT(*) FROM cb_login_attempts WHERE ip = ? AND created_at >= ?', [$ip, $since]);
        return $byIdent >= 6 || $byIp >= 25;
    }

    public function record(string $ident, string $ip): void
    {
        $this->exec('INSERT INTO cb_login_attempts (ident, ip, created_at) VALUES (?, ?, ?)', [$ident, $ip, now_dt()]);
        if (mt_rand(1, 40) === 1) {
            $this->exec('DELETE FROM cb_login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
    }

    public function clear(string $ident): void
    {
        $this->exec('DELETE FROM cb_login_attempts WHERE ident = ?', [$ident]);
    }
}
