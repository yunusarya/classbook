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
}
