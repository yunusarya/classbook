<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class TarunaModel extends AppModel
{

    public function byIdWithProgram(int $id): ?array
    {
        return $this->row('SELECT t.*, p.name AS program_name FROM cb_taruna t LEFT JOIN cb_programs p ON p.id = t.program_id WHERE t.id = ?', [$id]);
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_taruna WHERE id = ?', [$id]);
    }

    public function byNim(string $nim): ?array
    {
        return $this->row('SELECT * FROM cb_taruna WHERE nim = ?', [$nim]);
    }

    public function nimTaken(string $nim, int $exceptId = 0): bool
    {
        return (bool) $this->val('SELECT id FROM cb_taruna WHERE nim = ? AND id <> ?', [$nim, $exceptId]);
    }

    public function countActive(): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_taruna WHERE is_active = 1');
    }

    public function register(array $d): int
    {
        $this->exec(
            'INSERT INTO cb_taruna (nim, name, program_id, class_group, semester, whatsapp, password_hash, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['nim'], $d['name'], $d['program_id'], $d['class_group'] ?? null, $d['semester'], $d['whatsapp'], password_hash($d['password'], PASSWORD_DEFAULT), $d['active'] ?? 1, now_dt()]
        );
        return (int) $this->db->insert_id();
    }

    public function updateByAdmin(int $id, array $d): void
    {
        $this->exec('UPDATE cb_taruna SET nim = ?, name = ?, program_id = ?, class_group = ?, semester = ?, whatsapp = ?, is_active = ? WHERE id = ?',
            [$d['nim'], $d['name'], $d['program_id'], $d['class_group'] ?? null, $d['semester'], $d['whatsapp'], $d['active'], $id]);
    }

    public function updateProfile(int $id, int $semester, string $wa, ?string $classGroup = null): void
    {
        $this->exec('UPDATE cb_taruna SET semester = ?, whatsapp = ?, class_group = ? WHERE id = ?', [$semester, $wa, $classGroup, $id]);
    }

    public function setPassword(int $id, string $plain): void
    {
        $this->exec('UPDATE cb_taruna SET password_hash = ? WHERE id = ?', [password_hash($plain, PASSWORD_DEFAULT), $id]);
    }

    public function rehash(int $id, string $hash): void
    {
        $this->exec('UPDATE cb_taruna SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->exec('UPDATE cb_taruna SET last_login = ? WHERE id = ?', [now_dt(), $id]);
    }

    public function toggle(int $id): void
    {
        $this->exec('UPDATE cb_taruna SET is_active = 1 - is_active WHERE id = ?', [$id]);
    }

    public function bookingCount(int $id): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_bookings WHERE taruna_id = ?', [$id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_taruna WHERE id = ?', [$id]);
    }

    /** Hapus massal beserta booking & field-nya (ON DELETE CASCADE). Mengembalikan [jumlah taruna, jumlah booking]. */
    public function bulkRemove(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($v) => $v > 0)));
        $ids = array_slice($ids, 0, 500);
        if (! $ids) {
            return [0, 0];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $nBook = (int) $this->val("SELECT COUNT(*) FROM cb_bookings WHERE taruna_id IN ($in)", $ids);
        $nTaruna = $this->exec("DELETE FROM cb_taruna WHERE id IN ($in)", $ids);
        return [$nTaruna, $nBook];
    }

    /** Klausa filter daftar taruna admin. Mengembalikan [base SQL setelah SELECT, binds]. */
    private function filterBase(array $f): array
    {
        $w = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(t.nim LIKE ? OR t.name LIKE ? OR t.whatsapp LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like);
        }
        if ($f['program_id']) {
            $w[] = 't.program_id = ?';
            $p[] = $f['program_id'];
        }
        if ($f['semester']) {
            $w[] = 't.semester = ?';
            $p[] = $f['semester'];
        }
        if ($f['status'] === 'active' || $f['status'] === 'inactive') {
            $w[] = 't.is_active = ?';
            $p[] = $f['status'] === 'active' ? 1 : 0;
        }
        if ($f['booked'] === 'yes') {
            $w[] = 'EXISTS (SELECT 1 FROM cb_bookings bx WHERE bx.taruna_id = t.id)';
        } elseif ($f['booked'] === 'no') {
            $w[] = 'NOT EXISTS (SELECT 1 FROM cb_bookings bx WHERE bx.taruna_id = t.id)';
        }
        return ['FROM cb_taruna t LEFT JOIN cb_programs p ON p.id = t.program_id WHERE ' . implode(' AND ', $w), $p];
    }

    public function countFiltered(array $f): int
    {
        [$base, $p] = $this->filterBase($f);
        return (int) $this->val("SELECT COUNT(*) $base", $p);
    }

    public function listFiltered(array $f, int $limit, int $offset): array
    {
        [$base, $p] = $this->filterBase($f);
        return $this->rows(
            "SELECT t.*, p.name AS program_name, (SELECT COUNT(*) FROM cb_bookings b WHERE b.taruna_id = t.id) AS total_bookings
             $base ORDER BY t.nim LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $p
        );
    }

    public function exportFiltered(array $f): array
    {
        [$base, $p] = $this->filterBase($f);
        return $this->rows("SELECT t.*, p.name AS program_name, (SELECT COUNT(*) FROM cb_bookings b WHERE b.taruna_id = t.id) AS total_bookings $base ORDER BY t.nim", $p);
    }

    /** Pencarian taruna (nama / NIM) untuk pemilih pada form booking admin. */
    public function lookup(string $q, int $limit = 10): array
    {
        $q = trim($q);
        $w = '';
        $args = array();
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';
            $w = 'WHERE (t.name LIKE ? OR t.nim LIKE ?)';
            $args = array($like, $like);
        }
        return $this->rows(
            "SELECT t.id, t.name, t.nim, t.semester, t.class_group, t.is_active, p.name AS program_name
             FROM cb_taruna t LEFT JOIN cb_programs p ON p.id = t.program_id $w
             ORDER BY t.is_active DESC, t.name LIMIT " . (int) $limit,
            $args
        );
    }
}
