<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class BookingModel extends AppModel
{

    private const SELECT_FULL = 'SELECT b.*, r.name AS room_name, t.nim, t.name AS taruna_name, t.semester, t.whatsapp, p.name AS program_name
            FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN taruna t ON t.id = b.taruna_id LEFT JOIN programs p ON p.id = t.program_id';

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM bookings WHERE id = ?', [$id]);
    }

    public function byIdWithTaruna(int $id): ?array
    {
        return $this->row('SELECT b.*, t.nim, t.name AS taruna_name FROM bookings b JOIN taruna t ON t.id = b.taruna_id WHERE b.id = ?', [$id]);
    }

    public function ownedBy(int $id, int $tarunaId): ?array
    {
        return $this->row('SELECT * FROM bookings WHERE id = ? AND taruna_id = ?', [$id, $tarunaId]);
    }

    public function ticket(string $code, int $tarunaId): ?array
    {
        return $this->row('SELECT b.*, r.name AS room_name, r.floor FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.code = ? AND b.taruna_id = ?', [$code, $tarunaId]);
    }

    public function codeExists(string $code): bool
    {
        return (bool) $this->val('SELECT id FROM bookings WHERE code = ?', [$code]);
    }

    public function conflicts(int $roomId, string $date, string $start, string $end, ?int $excludeId = null): array
    {
        $sql = "SELECT b.*, t.name AS taruna_name, t.nim FROM bookings b JOIN taruna t ON t.id = b.taruna_id
                WHERE b.room_id = ? AND b.booking_date = ? AND b.status IN ('pending','approved')
                  AND b.start_time < ? AND b.end_time > ?";
        $p = [$roomId, $date, $end . ':00', $start . ':00'];
        if ($excludeId) {
            $sql .= ' AND b.id <> ?';
            $p[] = $excludeId;
        }
        return $this->rows($sql, $p);
    }

    public function activeFutureCount(int $tarunaId): int
    {
        return (int) $this->val(
            "SELECT COUNT(*) FROM bookings WHERE taruna_id = ? AND status IN ('pending','approved')
             AND (booking_date > ? OR (booking_date = ? AND end_time > ?))",
            [$tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->exec('UPDATE bookings SET status = ?, updated_at = ? WHERE id = ?', [$status, now_dt(), $id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM bookings WHERE id = ?', [$id]);
    }

    /** Booking aktif pada satu tanggal, lengkap dengan peminjam (untuk grid & daftar). */
    public function activeOnDate(string $date): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, p.name AS program_name
             FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN taruna t ON t.id = b.taruna_id LEFT JOIN programs p ON p.id = t.program_id
             WHERE b.booking_date = ? AND b.status IN ('pending','approved') ORDER BY b.start_time, r.name",
            [$date]
        );
    }

    /** Kalender booking taruna (Mendatang / Riwayat). */
    private function tabWhere(string $tab): array
    {
        if ($tab === 'upcoming') {
            return ["b.status IN ('pending','approved') AND (b.booking_date > ? OR (b.booking_date = ? AND b.end_time > ?))", 'b.booking_date ASC, b.start_time ASC'];
        }
        return ["NOT (b.status IN ('pending','approved') AND (b.booking_date > ? OR (b.booking_date = ? AND b.end_time > ?)))", 'b.booking_date DESC, b.start_time DESC'];
    }

    public function countForTaruna(int $tarunaId, string $tab): int
    {
        [$where] = $this->tabWhere($tab);
        return (int) $this->val("SELECT COUNT(*) FROM bookings b WHERE b.taruna_id = ? AND $where", [$tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]);
    }

    public function listForTaruna(int $tarunaId, string $tab, int $limit, int $offset): array
    {
        [$where, $order] = $this->tabWhere($tab);
        return $this->rows(
            "SELECT b.*, r.name AS room_name FROM bookings b JOIN rooms r ON r.id = b.room_id
             WHERE b.taruna_id = ? AND $where ORDER BY $order LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            [$tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function upcomingForTaruna(int $tarunaId, int $limit = 5): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name FROM bookings b JOIN rooms r ON r.id = b.room_id
             WHERE b.taruna_id = ? AND b.status IN ('pending','approved') AND (b.booking_date > ? OR (b.booking_date = ? AND b.end_time > ?))
             ORDER BY b.booking_date, b.start_time LIMIT " . (int) $limit,
            [$tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    /* ---------- Filter laporan & daftar admin ---------- */

    public function filterSql(string $from, string $to, array $f): array
    {
        $w = ['b.booking_date BETWEEN ? AND ?'];
        $p = [$from, $to];
        if (! empty($f['room_id'])) {
            $w[] = 'b.room_id = ?';
            $p[] = (int) $f['room_id'];
        }
        if (! empty($f['program_id'])) {
            $w[] = 't.program_id = ?';
            $p[] = (int) $f['program_id'];
        }
        if (! empty($f['semester'])) {
            $w[] = 't.semester = ?';
            $p[] = (int) $f['semester'];
        }
        if (! empty($f['campus'])) {
            $w[] = 'b.campus = ?';
            $p[] = (string) $f['campus'];
        }
        if (! empty($f['status']) && in_array($f['status'], ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $w[] = 'b.status = ?';
            $p[] = $f['status'];
        }
        if (! empty($f['lecturer'])) {
            $w[] = 'b.lecturer_name LIKE ?';
            $p[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $f['lecturer']) . '%';
        }
        if (! empty($f['q'])) {
            $w[] = '(t.nim LIKE ? OR t.name LIKE ? OR b.code LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like);
        }
        return [implode(' AND ', $w), $p];
    }

    public function rowsBetween(string $from, string $to, array $f = []): array
    {
        [$where, $p] = $this->filterSql($from, $to, $f);
        return $this->rows(self::SELECT_FULL . " WHERE $where ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC", $p);
    }

    public function countFiltered(string $from, string $to, array $f): int
    {
        [$where, $p] = $this->filterSql($from, $to, $f);
        return (int) $this->val('SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN taruna t ON t.id = b.taruna_id LEFT JOIN programs p ON p.id = t.program_id WHERE ' . $where, $p);
    }

    public function pageFiltered(string $from, string $to, array $f, int $limit, int $offset): array
    {
        [$where, $p] = $this->filterSql($from, $to, $f);
        return $this->rows(self::SELECT_FULL . " WHERE $where ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $p);
    }

    /* ---------- Dashboard ---------- */

    public function countOnDate(string $date): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status IN ('pending','approved')", [$date]);
    }

    public function pendingCount(string $from): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND booking_date >= ?", [$from]);
    }

    public function upcomingCount(): int
    {
        return (int) $this->val(
            "SELECT COUNT(*) FROM bookings WHERE status IN ('pending','approved') AND (booking_date > ? OR (booking_date = ? AND end_time > ?))",
            [date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function pendingList(string $from, int $limit = 8): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp FROM bookings b
             JOIN rooms r ON r.id = b.room_id JOIN taruna t ON t.id = b.taruna_id
             WHERE b.status = 'pending' AND b.booking_date >= ? ORDER BY b.booking_date, b.start_time LIMIT " . (int) $limit,
            [$from]
        );
    }

    /* ---------- Penulisan (dipanggil BookingService di dalam transaksi) ---------- */

    public function lockRoom(int $roomId): ?array
    {
        return $this->row('SELECT id, name, capacity, is_active, campus FROM rooms WHERE id = ? FOR UPDATE', [$roomId]);
    }

    public function insertBooking(array $v): int
    {
        $this->exec(
            'INSERT INTO bookings (code, taruna_id, room_id, booking_date, start_time, end_time, purpose, lecturer_name, course_name, campus, participants, status, admin_note, created_by_admin, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $v
        );
        return (int) $this->db->insert_id();
    }

    public function updateBooking(int $id, array $v): void
    {
        $this->exec(
            'UPDATE bookings SET room_id = ?, booking_date = ?, start_time = ?, end_time = ?, purpose = ?, lecturer_name = ?, course_name = ?, campus = ?, participants = ?,
             status = ?, admin_note = ?, updated_at = ? WHERE id = ?',
            array_merge($v, [$id])
        );
    }
}
