<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Laporan kerusakan/keluhan ruang dari taruna. */
class DamageReportModel extends AppModel
{
    const STATUSES = ['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'];
    const MAX_PER_DAY = 20;

    /** Pilihan keluhan baku (ceklist) untuk laporan taruna. */
    const CHOICES = array(
        'AC kurang dingin', 'AC rusak', 'Remote AC tidak ada', 'Proyektor tidak jelas', 'Proyektor rusak',
        'Spidol rusak', 'Spidol hilang', 'Penghapus hilang', 'Papan tulis rusak', 'Kabel VGA rusak', 'Kabel HDMI rusak',
        'Kelas kotor', 'Kursi rusak', 'Kursi kurang', 'Komputer trouble', 'Internet lemot', 'Stopkontak rusak', 'Kipas rusak',
    );

    /** Booking milik taruna yang boleh dilaporkan: disetujui, hari ini atau maksimal 14 hari lalu. */
    public function eligibleBooking(string $code, int $tarunaId): ?array
    {
        return $this->row(
            "SELECT b.*, r.name AS room_name FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id
             WHERE b.code = ? AND b.taruna_id = ? AND b.status = 'approved'
               AND b.booking_date <= CURDATE() AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)",
            [$code, $tarunaId]
        );
    }

    /** Barang di ruang (nama saja, tanpa duplikat) untuk pilihan pada formulir laporan. */
    public function itemsForRoom(int $roomId): array
    {
        return $this->rows(
            "SELECT MIN(a.id) AS id, c.name FROM cb_room_assets a JOIN cb_asset_catalog c ON c.id = a.catalog_id
             WHERE a.room_id = ? GROUP BY c.name ORDER BY c.name",
            [$roomId]
        );
    }

    public function todayCount(int $tarunaId): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_damage_reports WHERE taruna_id = ? AND created_at >= CURDATE()', [$tarunaId]);
    }

    public function openDuplicate(int $tarunaId, int $roomId, string $label): bool
    {
        return (bool) $this->val("SELECT id FROM cb_damage_reports WHERE taruna_id = ? AND room_id = ? AND item_label = ? AND status <> 'selesai'", [$tarunaId, $roomId, $label]);
    }

    public function create(array $d): int
    {
        $this->exec(
            'INSERT INTO cb_damage_reports (room_id, booking_id, taruna_id, reporter_name, reporter_nim, asset_id, item_label, note, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['room_id'], $d['booking_id'], $d['taruna_id'], $d['name'], $d['nim'], $d['asset_id'], $d['label'], $d['note'], 'baru', now_dt()]
        );
        return (int) $this->db->insert_id();
    }

    /** Laporan kerusakan ruang ujian oleh PPK. */
    public function createExam(int $examRoom, ?int $examId, string $reporter, string $label, string $note): int
    {
        $this->exec(
            "INSERT INTO cb_damage_reports (room_id, exam_room, exam_id, booking_id, taruna_id, reporter_name, reporter_nim, asset_id, item_label, note, status, created_at)
             VALUES (NULL, ?, ?, NULL, NULL, ?, 'PPK', NULL, ?, ?, 'baru', ?)",
            [$examRoom, $examId, $reporter, $label, $note, now_dt()]
        );
        return (int) $this->db->insert_id();
    }

    public function openExamDuplicate(int $examRoom, string $label): bool
    {
        return (bool) $this->val("SELECT id FROM cb_damage_reports WHERE exam_room = ? AND item_label = ? AND status <> 'selesai'", [$examRoom, $label]);
    }

    public function examReports(int $limit = 30): array
    {
        return $this->rows('SELECT * FROM cb_damage_reports WHERE exam_room IS NOT NULL ORDER BY id DESC LIMIT ' . (int) $limit);
    }

    /** Statistik dashboard laporan kerusakan; $from kosong = seluruh waktu. */
    public function stats(string $from): array
    {
        $w = $from !== '' ? 'd.created_at >= ?' : '1=1';
        $b = $from !== '' ? array($from . ' 00:00:00') : array();
        $room = "COALESCE(r.name, CONCAT('Ruang Ujian ', d.exam_room))";
        $o = array();
        $o['total'] = (int) $this->val("SELECT COUNT(*) FROM cb_damage_reports d WHERE $w", $b);
        $o['open'] = (int) $this->val("SELECT COUNT(*) FROM cb_damage_reports d WHERE $w AND d.status <> 'selesai'", $b);
        $o['done'] = (int) $this->val("SELECT COUNT(*) FROM cb_damage_reports d WHERE $w AND d.status = 'selesai'", $b);
        $o['avgHours'] = round((float) $this->val("SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, d.created_at, d.updated_at)),0)/60 FROM cb_damage_reports d WHERE $w AND d.status = 'selesai' AND d.updated_at IS NOT NULL", $b), 1);
        $o['byItem'] = $this->rows("SELECT d.item_label AS label, COUNT(*) AS n FROM cb_damage_reports d WHERE $w GROUP BY d.item_label ORDER BY n DESC, label LIMIT 12", $b);
        $o['byRoom'] = $this->rows("SELECT $room AS label, COUNT(*) AS n FROM cb_damage_reports d LEFT JOIN cb_rooms r ON r.id = d.room_id WHERE $w GROUP BY label ORDER BY n DESC, label LIMIT 10", $b);
        $o['byMonth'] = $this->rows("SELECT DATE_FORMAT(d.created_at,'%Y-%m') AS label, COUNT(*) AS n FROM cb_damage_reports d WHERE $w GROUP BY label ORDER BY label", $b);
        $o['byStatus'] = $this->rows("SELECT d.status AS label, COUNT(*) AS n FROM cb_damage_reports d WHERE $w GROUP BY d.status", $b);
        $o['bySource'] = $this->rows("SELECT IF(d.exam_room IS NULL, 'Taruna', 'PPK (ruang ujian)') AS label, COUNT(*) AS n FROM cb_damage_reports d WHERE $w GROUP BY label", $b);
        $o['roomItem'] = $this->rows("SELECT $room AS room, d.item_label AS item, COUNT(*) AS n FROM cb_damage_reports d LEFT JOIN cb_rooms r ON r.id = d.room_id WHERE $w GROUP BY room, d.item_label ORDER BY n DESC LIMIT 8", $b);
        return $o;
    }

    public function forTaruna(int $tarunaId, int $limit = 20): array
    {
        return $this->rows(
            'SELECT d.*, r.name AS room_name FROM cb_damage_reports d JOIN cb_rooms r ON r.id = d.room_id WHERE d.taruna_id = ? ORDER BY d.id DESC LIMIT ' . (int) $limit,
            [$tarunaId]
        );
    }

    public function newCount(): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM cb_damage_reports WHERE status = 'baru'");
    }

    private function where(string $status, string $q): array
    {
        $w = ['1=1'];
        $p = [];
        if (isset(self::STATUSES[$status])) {
            $w[] = 'd.status = ?';
            $p[] = $status;
        } elseif ($status === 'aktif') {
            $w[] = "d.status <> 'selesai'";
        }
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $w[] = "(COALESCE(r.name, CONCAT('Ruang Ujian ', d.exam_room)) LIKE ? OR d.item_label LIKE ? OR d.reporter_name LIKE ? OR d.reporter_nim LIKE ? OR d.note LIKE ?)";
            array_push($p, $like, $like, $like, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    public function countAdmin(string $status, string $q): int
    {
        [$w, $p] = $this->where($status, $q);
        return (int) $this->val("SELECT COUNT(*) FROM cb_damage_reports d LEFT JOIN cb_rooms r ON r.id = d.room_id WHERE $w", $p);
    }

    public function listAdmin(string $status, string $q, int $limit, int $offset): array
    {
        [$w, $p] = $this->where($status, $q);
        return $this->rows(
            "SELECT d.*, COALESCE(r.name, CONCAT('Ruang Ujian ', d.exam_room)) AS room_name, t.whatsapp, a.condition_status AS asset_condition
             FROM cb_damage_reports d LEFT JOIN cb_rooms r ON r.id = d.room_id LEFT JOIN cb_taruna t ON t.id = d.taruna_id LEFT JOIN cb_room_assets a ON a.id = d.asset_id
             WHERE $w ORDER BY (d.status = 'selesai'), d.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $p
        );
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_damage_reports WHERE id = ?', [$id]);
    }

    public function updateAdmin(int $id, string $status, ?string $adminNote): void
    {
        $this->exec('UPDATE cb_damage_reports SET status = ?, admin_note = ?, updated_at = ? WHERE id = ?', [$status, $adminNote, now_dt(), $id]);
    }

    public function setAssetCondition(int $assetId, int $roomId, string $cond): void
    {
        $this->exec('UPDATE cb_room_assets SET condition_status = ? WHERE id = ? AND room_id = ?', [$cond, $assetId, $roomId]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_damage_reports WHERE id = ?', [$id]);
    }
}
