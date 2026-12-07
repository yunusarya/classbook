<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class LecturerModel extends AppModel
{
    /** Normalisasi nama: rapikan spasi, batasi panjang. */
    public static function clean($x): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $x)), 0, 120);
    }

    public function count(string $q = ''): int
    {
        $w = $q !== '' ? 'WHERE name LIKE ?' : '';
        return (int) $this->val("SELECT COUNT(*) FROM cb_lecturers $w", $q !== '' ? ['%' . $this->esc($q) . '%'] : []);
    }

    public function list(string $q, int $limit, int $offset): array
    {
        $w = $q !== '' ? 'WHERE name LIKE ?' : '';
        $p = $q !== '' ? ['%' . $this->esc($q) . '%'] : [];
        return $this->rows("SELECT * FROM cb_lecturers $w ORDER BY name LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $p);
    }

    private function esc(string $q): string
    {
        return addcslashes($q, '%_\\');
    }

    /** Pencarian untuk taruna (hanya dosen aktif). */
    public function search(string $q, int $limit = 10): array
    {
        $q = self::clean($q);
        if ($q === '') {
            return $this->rows('SELECT id, name FROM cb_lecturers WHERE is_active = 1 ORDER BY name LIMIT ' . (int) $limit);
        }
        $like = $this->esc($q);
        return $this->rows(
            'SELECT id, name FROM cb_lecturers WHERE is_active = 1 AND name LIKE ? ORDER BY (name LIKE ?) DESC, name LIMIT ' . (int) $limit,
            ['%' . $like . '%', $like . '%']
        );
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_lecturers WHERE id = ?', [$id]);
    }

    public function activeById(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_lecturers WHERE id = ? AND is_active = 1', [$id]);
    }

    public function nameTaken(string $name, int $exceptId): bool
    {
        return (bool) $this->val('SELECT id FROM cb_lecturers WHERE name = ? AND id <> ?', [$name, $exceptId]);
    }

    public function save(int $id, string $name, bool $active): int
    {
        if ($id) {
            $this->exec('UPDATE cb_lecturers SET name = ?, is_active = ? WHERE id = ?', [$name, $active ? 1 : 0, $id]);
            return $id;
        }
        $this->exec('INSERT INTO cb_lecturers (name, is_active) VALUES (?, ?)', [$name, $active ? 1 : 0]);
        return (int) $this->db->insert_id();
    }

    public function setActive(int $id, bool $active): void
    {
        $this->exec('UPDATE cb_lecturers SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_lecturers WHERE id = ?', [$id]);
    }

    /** Impor banyak nama (satu per baris); mengembalikan [ditambah, sudah ada]. */
    public function importNames(array $names): array
    {
        $add = 0;
        $dup = 0;
        foreach ($names as $n) {
            $n = self::clean($n);
            if ($n === '' || mb_strlen($n) < 3) {
                continue;
            }
            $r = $this->exec('INSERT IGNORE INTO cb_lecturers (name, is_active) VALUES (?, 1)', [$n]);
            $r ? $add++ : $dup++;
        }
        return [$add, $dup];
    }

    public function seedIfEmpty(): void
    {
        if ((int) $this->val('SELECT COUNT(*) FROM cb_lecturers') > 0) {
            return;
        }
        $f = APPPATH . 'database/dosen.txt';
        if (is_file($f)) {
            $this->importNames(preg_split('/\R/u', (string) file_get_contents($f)));
        }
    }
    // ---------- Akun dosen (login, profil, nomor HP) ----------

    public function byUsername(string $u): ?array
    {
        return $this->row('SELECT * FROM cb_lecturers WHERE username = ?', [$u]);
    }

    public function touchLogin(int $id): void
    {
        $this->exec('UPDATE cb_lecturers SET last_login = ? WHERE id = ?', [now_dt(), $id]);
    }

    public function usernameTaken(string $u, int $exceptId): bool
    {
        return (bool) $this->val('SELECT id FROM cb_lecturers WHERE username = ? AND id <> ?', [$u, $exceptId]);
    }

    public static function validUsername(string $u): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9._-]{2,38}[a-z0-9]$/', $u);
    }

    public function setPassword(int $id, string $pass): void
    {
        $this->exec('UPDATE cb_lecturers SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
    }

    public function rehash(int $id, string $hash): void
    {
        $this->exec('UPDATE cb_lecturers SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public function setAccount(int $id, ?string $username, ?string $whatsapp): void
    {
        $this->exec('UPDATE cb_lecturers SET username = ?, whatsapp = ? WHERE id = ?', [$username === '' ? null : $username, $whatsapp === '' ? null : $whatsapp, $id]);
    }

    public function updateProfile(int $id, string $username, ?string $whatsapp): void
    {
        $this->setAccount($id, $username, $whatsapp);
    }

    /** Ganti nama dosen sekaligus pada booking lama agar jadwal mengajarnya tetap terhubung. */
    public function rename(int $id, string $newName): void
    {
        $old = $this->byId($id);
        if ($old && $old['name'] !== $newName) {
            $this->exec('UPDATE cb_bookings SET lecturer_name = ? WHERE lecturer_name = ?', [$newName, $old['name']]);
        }
    }

    /** Usulan username dari nama: bagian sebelum koma, tanpa gelar depan; mis. "ABDUL ROHIM" -> abdul.rohim. */
    public static function suggestUsername(string $name): string
    {
        $base = trim(explode(',', $name)[0]);
        $parts = preg_split('/\s+/u', $base);
        $keep = array();
        foreach ($parts as $p) {
            $plain = strtolower(preg_replace('/[^A-Za-z]/', '', $p));
            if (! $keep && (substr($p, -1) === '.' || in_array($plain, array('dr', 'ir', 'prof', 'drs', 'dra', 'hj', 'h', 'kapt', 'capt'), true))) {
                continue; // lewati gelar di depan
            }
            if ($plain !== '') {
                $keep[] = $plain;
            }
        }
        $u = implode('.', array_slice($keep, 0, 3));
        $u = substr($u, 0, 30);
        return strlen($u) >= 3 ? $u : 'dosen';
    }

    /** Sandi acak mudah dibaca (tanpa huruf/angka yang mirip): 8 karakter, mis. "mk7tq3xd". */
    public static function randomPassword(int $len = 8): string
    {
        $cs = 'abcdefghjkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $cs[random_int(0, strlen($cs) - 1)];
        }
        return $out;
    }

    /** Buat username + sandi untuk semua dosen yang belum punya akun. Mengembalikan daftar [nama, username, sandi]. */
    public function generateAccounts(): array
    {
        $out = array();
        foreach ($this->rows("SELECT id, name FROM cb_lecturers WHERE username IS NULL OR username = '' ORDER BY name") as $r) {
            $base = self::suggestUsername($r['name']);
            $u = $base;
            $n = 1;
            while ($this->usernameTaken($u, (int) $r['id'])) {
                $n++;
                $u = substr($base, 0, 36) . $n;
            }
            $pass = self::randomPassword();
            $this->exec('UPDATE cb_lecturers SET username = ?, password_hash = ? WHERE id = ?', [$u, password_hash($pass, PASSWORD_DEFAULT), (int) $r['id']]);
            $out[] = array($r['name'], $u, $pass);
        }
        return $out;
    }

    public function byName(string $name): ?array
    {
        return $this->row('SELECT * FROM cb_lecturers WHERE name = ?', [$name]);
    }

    public function countWithoutPhone(): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM cb_lecturers WHERE is_active = 1 AND (whatsapp IS NULL OR whatsapp = '')");
    }

    /** Data dosen untuk ekspor (tanpa sandi), lengkap dengan jumlah booking. */
    public function exportRows(string $q): array
    {
        $w = $q !== '' ? 'WHERE l.name LIKE ?' : '';
        $p = $q !== '' ? ['%' . $this->esc($q) . '%'] : [];
        return $this->rows(
            "SELECT l.*, (SELECT COUNT(*) FROM cb_bookings b WHERE b.lecturer_name = l.name AND b.status IN ('pending','approved','selesai')) AS total_bookings,
                    (SELECT COUNT(*) FROM cb_bookings b WHERE b.lecturer_name = l.name AND b.status IN ('pending','approved') AND (b.booking_date > CURDATE() OR (b.booking_date = CURDATE() AND b.end_time > CURTIME()))) AS upcoming
             FROM cb_lecturers l $w ORDER BY l.name",
            $p
        );
    }
}
