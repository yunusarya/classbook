<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Peminjaman barang dari PUSTIK dan Rumah Tangga. */
class LoanModel extends AppModel
{
    const OWNERS = array('pustik' => 'PUSTIK', 'rumah_tangga' => 'Rumah Tangga');
    const STATUSES = array('pending' => 'Menunggu persetujuan', 'approved' => 'Dipinjam', 'returned' => 'Clear', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan');
    const MAX_ACTIVE = 3;
    const PUSTIK_SEED = array(
        'Satu Set Inventaris MPLM 1 (Webcam, Tripod, Sound, Konverter HDMI)|1', 'Konverter HDMI 1|1', 'Konverter HDMI 2|1', 'Konverter HDMI 3|1', 'Konverter HDMI 4|1',
        'Webcam 1|1', 'Webcam 2|1', 'Kabel VGA Pendek|1', 'Kabel VGA Panjang|1', 'Kabel HDMI Pendek|1', 'Kabel HDMI Panjang|1',
        'Proyektor Pi (Kabel VGA, Kabel Power, Roll Listrik, Tas)|3', 'Laptop Inventaris 1 (Blue)|1', 'Laptop Inventaris 2 (Gold 1)|1', 'Laptop Inventaris 3 (Gold 2)|1',
        'Speaker Logitech|1', 'Tripod 1|1', 'Tripod 2|1', 'Roll Listrik|1', 'Satu Set Inventaris MPLM 2 (Webcam, Tripod, Sound, Konverter HDMI)|1',
    );

    public function seedPustik(): void
    {
        foreach (self::PUSTIK_SEED as $line) {
            list($name, $stock) = explode('|', $line);
            $this->exec('INSERT INTO cb_loan_items (owner, name, stock, is_active, created_at) VALUES (?, ?, ?, 1, ?)', array('pustik', $name, (int) $stock, now_dt()));
        }
    }

    // ---- Aset pinjaman -------------------------------------------------
    public function items(?string $owner, bool $activeOnly = false): array
    {
        $w = array();
        $b = array();
        if ($owner !== null) {
            $w[] = 'i.owner = ?';
            $b[] = $owner;
        }
        if ($activeOnly) {
            $w[] = 'i.is_active = 1';
        }
        return $this->rows(
            "SELECT i.*, COALESCE((SELECT SUM(l.qty) FROM cb_loans l WHERE l.item_id = i.id AND l.status IN ('pending','approved')), 0) AS used
             FROM cb_loan_items i" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY i.owner, i.name',
            $b
        );
    }

    public function item(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_loan_items WHERE id = ?', array($id));
    }

    public function addItem(string $owner, string $name, int $stock): void
    {
        $this->exec('INSERT INTO cb_loan_items (owner, name, stock, is_active, created_at) VALUES (?, ?, ?, 1, ?)', array($owner, $name, max(0, $stock), now_dt()));
    }

    public function updateItem(int $id, string $name, int $stock, int $active): void
    {
        $this->exec('UPDATE cb_loan_items SET name = ?, stock = ?, is_active = ? WHERE id = ?', array($name, max(0, $stock), $active ? 1 : 0, $id));
        $this->exec("UPDATE cb_loans SET item_name = ? WHERE item_id = ? AND status IN ('pending','approved')", array($name, $id));
    }

    /** true = dihapus; false = hanya dinonaktifkan karena sudah punya riwayat pinjaman. */
    public function removeItem(int $id): bool
    {
        if ((int) $this->val('SELECT COUNT(*) FROM cb_loans WHERE item_id = ?', array($id)) > 0) {
            $this->exec('UPDATE cb_loan_items SET is_active = 0 WHERE id = ?', array($id));
            return false;
        }
        $this->exec('DELETE FROM cb_loan_items WHERE id = ?', array($id));
        return true;
    }

    // ---- Pinjaman ------------------------------------------------------
    public function activeCount(int $tarunaId): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM cb_loans WHERE taruna_id = ? AND status IN ('pending','approved')", array($tarunaId));
    }

    /** Ajukan pinjaman; stok dikunci agar tidak terpinjam melebihi jumlah. */
    public function request(int $tarunaId, int $itemId, int $qty, string $note): array
    {
        $db = $this->db;
        $db->trans_begin();
        try {
            $it = $this->row('SELECT * FROM cb_loan_items WHERE id = ? FOR UPDATE', array($itemId));
            if (! $it || ! (int) $it['is_active']) {
                $db->trans_rollback();
                return array('ok' => false, 'error' => 'Barang tidak tersedia.');
            }
            $used = (int) $this->val("SELECT COALESCE(SUM(qty),0) FROM cb_loans WHERE item_id = ? AND status IN ('pending','approved')", array($itemId));
            if ($qty < 1 || $qty > (int) $it['stock'] - $used) {
                $db->trans_rollback();
                return array('ok' => false, 'error' => 'Stok barang tidak mencukupi.');
            }
            if ($this->activeCount($tarunaId) >= self::MAX_ACTIVE) {
                $db->trans_rollback();
                return array('ok' => false, 'error' => 'Batas pinjaman aktif tercapai (' . self::MAX_ACTIVE . ' barang). Kembalikan dulu pinjaman sebelumnya.');
            }
            $code = 'PJ' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $this->exec("INSERT INTO cb_loans (code, taruna_id, owner, item_id, item_name, qty, note, status, requested_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)",
                array($code, $tarunaId, $it['owner'], $itemId, $it['name'], $qty, $note !== '' ? $note : null, now_dt()));
            $db->trans_commit();
            return array('ok' => true, 'code' => $code, 'item' => $it['name'], 'owner' => $it['owner']);
        } catch (Throwable $e) {
            $db->trans_rollback();
            log_message('error', 'loan request: ' . $e->getMessage());
            return array('ok' => false, 'error' => 'Terjadi kesalahan saat menyimpan pinjaman.');
        }
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_loans WHERE id = ?', array($id));
    }

    public function forTaruna(int $tarunaId, bool $active): array
    {
        return $this->rows(
            'SELECT * FROM cb_loans WHERE taruna_id = ? AND status ' . ($active ? "IN ('pending','approved')" : "NOT IN ('pending','approved')") . ' ORDER BY requested_at DESC LIMIT 100',
            array($tarunaId)
        );
    }

    public function setStatus(int $id, string $status, ?string $adminName = null): void
    {
        if ($status === 'approved') {
            $this->exec('UPDATE cb_loans SET status = ?, approved_at = ?, approved_by = ? WHERE id = ?', array($status, now_dt(), $adminName, $id));
        } elseif ($status === 'returned') {
            $this->exec('UPDATE cb_loans SET status = ?, returned_at = ? WHERE id = ?', array($status, now_dt(), $id));
        } else {
            $this->exec('UPDATE cb_loans SET status = ? WHERE id = ?', array($status, $id));
        }
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_loans WHERE id = ?', array($id));
    }

    /** Statistik dashboard peminjaman pada tempat yang boleh dilihat; pinjaman ditolak/dibatalkan tidak dihitung. */
    public function stats(array $owners, string $from): array
    {
        $in = implode(',', array_fill(0, count($owners), '?'));
        $w = "l.owner IN ($in) AND l.status NOT IN ('rejected','cancelled')" . ($from !== '' ? ' AND l.requested_at >= ?' : '');
        $b = array_values($owners);
        if ($from !== '') {
            $b[] = $from . ' 00:00:00';
        }
        $o = array();
        $o['total'] = (int) $this->val("SELECT COUNT(*) FROM cb_loans l WHERE $w", $b);
        $o['qty'] = (int) $this->val("SELECT COALESCE(SUM(l.qty),0) FROM cb_loans l WHERE $w", $b);
        $o['borrowed'] = (int) $this->val("SELECT COUNT(*) FROM cb_loans l WHERE l.owner IN ($in) AND l.status = 'approved'", array_values($owners));
        $o['pending'] = (int) $this->val("SELECT COUNT(*) FROM cb_loans l WHERE l.owner IN ($in) AND l.status = 'pending'", array_values($owners));
        $o['avgHours'] = round((float) $this->val("SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, l.approved_at, l.returned_at)),0)/60 FROM cb_loans l WHERE $w AND l.status = 'returned' AND l.approved_at IS NOT NULL AND l.returned_at IS NOT NULL", $b), 1);
        $o['byItem'] = $this->rows("SELECT l.item_name AS label, COUNT(*) AS n, SUM(l.qty) AS q FROM cb_loans l WHERE $w GROUP BY l.item_name ORDER BY n DESC, label LIMIT 12", $b);
        $o['byOwner'] = $this->rows("SELECT l.owner AS label, COUNT(*) AS n FROM cb_loans l WHERE $w GROUP BY l.owner", $b);
        $o['byMonth'] = $this->rows("SELECT DATE_FORMAT(l.requested_at,'%Y-%m') AS label, COUNT(*) AS n FROM cb_loans l WHERE $w GROUP BY label ORDER BY label", $b);
        $o['byProgram'] = $this->rows("SELECT COALESCE(p.name,'-') AS label, COUNT(*) AS n FROM cb_loans l JOIN cb_taruna t ON t.id = l.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id WHERE $w GROUP BY label ORDER BY n DESC", $b);
        $o['borrowers'] = $this->rows("SELECT t.name AS label, COUNT(*) AS n FROM cb_loans l JOIN cb_taruna t ON t.id = l.taruna_id WHERE $w GROUP BY t.id, t.name ORDER BY n DESC, label LIMIT 8", $b);
        $o['lateNow'] = $this->rows("SELECT l.item_name, l.approved_at, t.name AS taruna_name, t.nim FROM cb_loans l JOIN cb_taruna t ON t.id = l.taruna_id WHERE l.owner IN ($in) AND l.status = 'approved' ORDER BY l.approved_at LIMIT 6", array_values($owners));
        return $o;
    }

    private function where(array $owners, string $status, string $q, array &$b): string
    {
        $b = array_values($owners);
        $w = 'l.owner IN (' . implode(',', array_fill(0, count($owners), '?')) . ')';
        if ($status === 'aktif') {
            $w .= " AND l.status IN ('pending','approved')";
        } elseif ($status !== 'all' && isset(self::STATUSES[$status])) {
            $w .= ' AND l.status = ?';
            $b[] = $status;
        }
        foreach (preg_split('/\s+/', trim($q)) ?: array() as $t) {
            if ($t === '') {
                continue;
            }
            $w .= ' AND (t.name LIKE ? OR t.nim LIKE ? OR l.item_name LIKE ? OR l.code LIKE ?)';
            $like = '%' . $t . '%';
            array_push($b, $like, $like, $like, $like);
        }
        return $w;
    }

    public function count(array $owners, string $status, string $q): int
    {
        $b = array();
        $w = $this->where($owners, $status, $q, $b);
        return (int) $this->val("SELECT COUNT(*) FROM cb_loans l JOIN cb_taruna t ON t.id = l.taruna_id WHERE $w", $b);
    }

    public function listAdmin(array $owners, string $status, string $q, int $limit, int $offset): array
    {
        $b = array();
        $w = $this->where($owners, $status, $q, $b);
        $b[] = $limit;
        $b[] = $offset;
        return $this->rows(
            "SELECT l.*, t.nim, t.name AS taruna_name, t.whatsapp, t.class_group, t.semester, p.name AS program_name
             FROM cb_loans l JOIN cb_taruna t ON t.id = l.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE $w ORDER BY (l.status = 'pending') DESC, l.requested_at DESC LIMIT ? OFFSET ?",
            $b
        );
    }
}
