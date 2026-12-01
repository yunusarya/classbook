<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class AdminModel extends AppModel
{

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM admins WHERE id = ?', [$id]);
    }

    public function byUsername(string $u): ?array
    {
        return $this->row('SELECT * FROM admins WHERE username = ?', [$u]);
    }

    public function all(): array
    {
        return $this->rows('SELECT * FROM admins ORDER BY username');
    }

    public function countAll(): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM admins');
    }

    public function usernameTaken(string $u): bool
    {
        return (bool) $this->val('SELECT id FROM admins WHERE username = ?', [$u]);
    }

    public function create(string $username, string $name, string $pass): void
    {
        $this->exec('INSERT INTO admins (username, name, password_hash, created_at) VALUES (?, ?, ?, ?)', [$username, $name, password_hash($pass, PASSWORD_DEFAULT), now_dt()]);
    }

    public function setPassword(int $id, string $pass): void
    {
        $this->exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->exec('UPDATE admins SET last_login = ? WHERE id = ?', [now_dt(), $id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM admins WHERE id = ?', [$id]);
    }
}
