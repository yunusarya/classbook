<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class BookingModel extends AppModel
{

    private const SELECT_FULL = 'SELECT b.*, r.name AS room_name, t.nim, t.name AS taruna_name, t.semester, t.whatsapp, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa
            FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id';

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_bookings WHERE id = ?', [$id]);
    }

    public function byIdWithTaruna(int $id): ?array
    {
        return $this->row('SELECT b.*, t.nim, t.name AS taruna_name FROM cb_bookings b JOIN cb_taruna t ON t.id = b.taruna_id WHERE b.id = ?', [$id]);
    }

    public function ownedBy(int $id, int $tarunaId): ?array
    {
        return $this->row('SELECT * FROM cb_bookings WHERE id = ? AND taruna_id = ?', [$id, $tarunaId]);
    }

    public function ticket(string $code, int $tarunaId): ?array
    {
        return $this->row('SELECT b.*, r.name AS room_name, r.floor, t.nim, t.name AS taruna_name, t.semester, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id WHERE b.code = ? AND (b.taruna_id = ? OR b.id IN (SELECT m.booking_id FROM cb_booking_members m WHERE m.taruna_id = ?))', [$code, $tarunaId, $tarunaId]);
    }

    /** Detail satu booking beserta data peminjam (untuk halaman detail peminjam). */
    public function detail(int $id): ?array
    {
        $b = $this->row('SELECT b.*, r.name AS room_name, r.floor, t.nim, t.name AS taruna_name, t.whatsapp, t.semester, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id WHERE b.id = ?', [$id]);
        return $b ?: null;
    }

    public function codeExists(string $code): bool
    {
        return (bool) $this->val('SELECT id FROM cb_bookings WHERE code = ?', [$code]);
    }

    public function conflicts(int $roomId, string $date, string $start, string $end, ?int $excludeId = null): array
    {
        $sql = "SELECT b.*, t.name AS taruna_name, t.nim FROM cb_bookings b JOIN cb_taruna t ON t.id = b.taruna_id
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
            "SELECT COUNT(*) FROM cb_bookings WHERE taruna_id = ? AND status IN ('pending','approved')
             AND (booking_date > ? OR (booking_date = ? AND end_time > ?))",
            [$tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->exec('UPDATE cb_bookings SET status = ?, updated_at = ? WHERE id = ?', [$status, now_dt(), $id]);
    }

    public function remove(int $id): void
    {
        try {
            $this->exec('DELETE FROM cb_booking_members WHERE booking_id = ?', [$id]);
        } catch (\Throwable $e) {
            log_message('error', 'remove members: ' . $e->getMessage());
        }
        $this->exec('DELETE FROM cb_bookings WHERE id = ?', [$id]);
    }

    /** Booking aktif pada satu tanggal, lengkap dengan peminjam (untuk grid & daftar). */
    public function activeOnDate(string $date): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE b.booking_date = ? AND b.status IN ('pending','approved') ORDER BY b.start_time, r.name",
            [$date]
        );
    }

    /** Cari booking aktif/selesai di semua tanggal; tiap kata harus cocok pada salah satu kolom. */
    public function searchSchedule(string $q, int $limit = 300): array
    {
        $words = array_slice(array_filter(preg_split('/\s+/', mb_substr($q, 0, 100))), 0, 6);
        $cols = array('t.name', 't.nim', 'b.course_name', 'b.lecturer_name', 'r.name', 'b.purpose', 'b.code', 'b.campus', 'b.combined_label', 'p.name', 'b.status');
        $where = array();
        $args = array();
        foreach ($words as $w) {
            $like = '%' . addcslashes($w, '%_\\') . '%';
            $parts = array();
            foreach ($cols as $c) {
                $parts[] = "$c LIKE ?";
                $args[] = $like;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        if (! $where) {
            return array();
        }
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE b.status IN ('pending','approved','selesai') AND " . implode(' AND ', $where)
            . ' ORDER BY b.booking_date DESC, b.start_time, r.name LIMIT ' . (int) $limit,
            $args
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
        return (int) $this->val("SELECT COUNT(*) FROM cb_bookings b WHERE (b.taruna_id = ? OR b.id IN (SELECT m.booking_id FROM cb_booking_members m WHERE m.taruna_id = ?)) AND $where", [$tarunaId, $tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]);
    }

    public function listForTaruna(int $tarunaId, string $tab, int $limit, int $offset): array
    {
        [$where, $order] = $this->tabWhere($tab);
        return $this->rows(
            "SELECT b.*, r.name AS room_name FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id
             WHERE (b.taruna_id = ? OR b.id IN (SELECT m.booking_id FROM cb_booking_members m WHERE m.taruna_id = ?)) AND $where ORDER BY $order LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            [$tarunaId, $tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function upcomingForTaruna(int $tarunaId, int $limit = 5): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id
             WHERE (b.taruna_id = ? OR b.id IN (SELECT m.booking_id FROM cb_booking_members m WHERE m.taruna_id = ?)) AND b.status IN ('pending','approved') AND (b.booking_date > ? OR (b.booking_date = ? AND b.end_time > ?))
             ORDER BY b.booking_date, b.start_time LIMIT " . (int) $limit,
            [$tarunaId, $tarunaId, date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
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
        if (! empty($f['status']) && in_array($f['status'], ['pending', 'approved', 'rejected', 'cancelled', 'selesai'], true)) {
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
        return (int) $this->val('SELECT COUNT(*) FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id WHERE ' . $where, $p);
    }

    public function pageFiltered(string $from, string $to, array $f, int $limit, int $offset): array
    {
        [$where, $p] = $this->filterSql($from, $to, $f);
        return $this->rows(self::SELECT_FULL . " WHERE $where ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $p);
    }

    /* ---------- Dashboard ---------- */

    public function countOnDate(string $date): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM cb_bookings WHERE booking_date = ? AND status IN ('pending','approved')", [$date]);
    }

    public function pendingCount(string $from): int
    {
        return (int) $this->val("SELECT COUNT(*) FROM cb_bookings WHERE status = 'pending' AND booking_date >= ?", [$from]);
    }

    public function upcomingCount(): int
    {
        return (int) $this->val(
            "SELECT COUNT(*) FROM cb_bookings WHERE status IN ('pending','approved') AND (booking_date > ? OR (booking_date = ? AND end_time > ?))",
            [date('Y-m-d'), date('Y-m-d'), date('H:i:s')]
        );
    }

    public function pendingList(string $from, int $limit = 8): array
    {
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp FROM cb_bookings b
             JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id
             WHERE b.status = 'pending' AND b.booking_date >= ? ORDER BY b.booking_date, b.start_time LIMIT " . (int) $limit,
            [$from]
        );
    }

    /* ---------- Penulisan (dipanggil BookingService di dalam transaksi) ---------- */

    public function lockRoom(int $roomId): ?array
    {
        return $this->row('SELECT id, name, capacity, is_active, campus FROM cb_rooms WHERE id = ? FOR UPDATE', [$roomId]);
    }

    public function insertBooking(array $v): int
    {
        $this->exec(
            'INSERT INTO cb_bookings (code, taruna_id, room_id, booking_date, start_time, end_time, purpose, lecturer_name, course_name, campus, participants, status, admin_note, created_by_admin, created_at, updated_at, is_combined, combined_program_id, combined_semester, combined_label, combined_class)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $v
        );
        return (int) $this->db->insert_id();
    }

    public function setCombined(int $id, int $on, $pid, $sem, $cls, $label): void
    {
        $this->exec('UPDATE cb_bookings SET is_combined = ?, combined_program_id = ?, combined_semester = ?, combined_class = ?, combined_label = ? WHERE id = ?', [$on, $pid, $sem, $cls, $label, $id]);
    }

    public function setRoom(int $id, int $roomId): void
    {
        $this->exec('UPDATE cb_bookings SET room_id = ?, updated_at = ? WHERE id = ?', [$roomId, now_dt(), $id]);
    }

    public function updateBooking(int $id, array $v): void
    {
        $this->exec(
            'UPDATE cb_bookings SET room_id = ?, booking_date = ?, start_time = ?, end_time = ?, purpose = ?, lecturer_name = ?, course_name = ?, campus = ?, participants = ?,
             status = ?, admin_note = ?, updated_at = ? WHERE id = ?',
            array_merge($v, [$id])
        );
    }
    // ---------- Portal dosen ----------

    private function dosenWhere(string $mode): string
    {
        $now = "(b.booking_date > CURDATE() OR (b.booking_date = CURDATE() AND b.end_time > CURTIME()))";
        if ($mode === 'upcoming') {
            return "b.lecturer_name = ? AND b.status IN ('pending','approved') AND $now";
        }
        return "b.lecturer_name = ? AND b.status IN ('approved','selesai') AND (b.status = 'selesai' OR NOT $now)";
    }

    public function teachingCount(string $lecturer, string $mode, string $q = ''): int
    {
        [$w, $a] = $this->dosenSearch($q);
        return (int) $this->val('SELECT COUNT(*) FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id WHERE ' . $this->dosenWhere($mode) . $w, array_merge(array($lecturer), $a));
    }

    public function teachingList(string $lecturer, string $mode, int $limit, int $offset, string $q = ''): array
    {
        [$w, $a] = $this->dosenSearch($q);
        $order = $mode === 'upcoming' ? 'b.booking_date ASC, b.start_time ASC' : 'b.booking_date DESC, b.start_time DESC';
        return $this->rows(
            "SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, t.class_group, p.name AS program_name
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE " . $this->dosenWhere($mode) . $w . " ORDER BY $order LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            array_merge(array($lecturer), $a)
        );
    }

    private function dosenSearch(string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return array('', array());
        }
        $like = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
        return array(' AND (b.course_name LIKE ? OR r.name LIKE ? OR t.name LIKE ? OR t.nim LIKE ? OR b.purpose LIKE ? OR b.code LIKE ?)', array($like, $like, $like, $like, $like, $like));
    }

    /** Data booking untuk notifikasi WhatsApp ke dosen. */
    public function forNotice(int $id): ?array
    {
        return $this->row(
            'SELECT b.*, r.name AS room_name, t.name AS taruna_name, t.nim FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id WHERE b.id = ?',
            [$id]
        );
    }

    /* ---------- Anggota kelas gabungan ---------- */

    /** Akun taruna aktif pada satu kelas (Prodi + Semester + Kelas). */
    public function accountsForClass(int $programId, int $semester, string $classGroup): array
    {
        return $this->rows('SELECT id, name, nim FROM cb_taruna WHERE program_id = ? AND semester = ? AND class_group = ? AND is_active = 1 ORDER BY name', [$programId, $semester, $classGroup]);
    }

    /**
     * Simpan anggota booking: pemesan + semua akun taruna dari tiap kelas gabungan (tiket masuk ke akun-akun tersebut).
     * @param array $items daftar ['program','semester','class'] ; kosong = bukan kelas gabungan.
     */
    public function syncMembers(int $bookingId, int $bookerId, array $items): void
    {
        $this->exec('DELETE FROM cb_booking_members WHERE booking_id = ?', [$bookingId]);
        if (! $items) {
            return;
        }
        $pm = new ProgramModel();
        $booker = $this->row('SELECT program_id, semester, class_group FROM cb_taruna WHERE id = ?', [$bookerId]);
        $seen = array();
        foreach ($items as $it) {
            $label = $pm->programName((int) $it['program']) . ' · Semester ' . (int) $it['semester'] . ' · Kelas ' . $it['class'];
            foreach ($this->accountsForClass((int) $it['program'], (int) $it['semester'], (string) $it['class']) as $a) {
                if (isset($seen[$a['id']])) {
                    continue;
                }
                $seen[$a['id']] = 1;
                $this->exec('INSERT INTO cb_booking_members (booking_id, taruna_id, role, class_label) VALUES (?, ?, ?, ?)', [$bookingId, (int) $a['id'], (int) $a['id'] === $bookerId ? 'pemesan' : 'anggota', $label]);
            }
        }
        if (! isset($seen[$bookerId])) {
            $this->exec('INSERT INTO cb_booking_members (booking_id, taruna_id, role, class_label) VALUES (?, ?, ?, NULL)', [$bookingId, $bookerId, 'pemesan']);
        }
    }

    /** Lampirkan daftar anggota ('members') pada baris booking kelas gabungan (satu query). */
    public function attachMembers(array $rows): array
    {
        $ids = array();
        foreach ($rows as $r) {
            if (! empty($r['is_combined'])) {
                $ids[] = (int) $r['id'];
            }
        }
        if (! $ids) {
            return $rows;
        }
        $m = array();
        foreach ($this->rows('SELECT m.booking_id, m.role, m.class_label, t.name, t.nim FROM cb_booking_members m JOIN cb_taruna t ON t.id = m.taruna_id WHERE m.booking_id IN (' . implode(',', $ids) . ') ORDER BY t.name') as $x) {
            $m[(int) $x['booking_id']][] = $x;
        }
        foreach ($rows as &$r) {
            if (! empty($r['is_combined'])) {
                $r['members'] = $m[(int) $r['id']] ?? array();
            }
        }
        unset($r);
        return $rows;
    }

    /** Booking aktif taruna (sebagai pemesan atau anggota gabungan) yang bentrok jam, di ruang mana pun. */
    public function tarunaBusy(int $tarunaId, string $date, string $start, string $end, ?int $excludeId = null): ?array
    {
        return $this->row(
            "SELECT b.code, b.start_time, b.end_time, b.course_name, r.name AS room_name FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id
             WHERE (b.taruna_id = ? OR b.id IN (SELECT m.booking_id FROM cb_booking_members m WHERE m.taruna_id = ?)) AND b.booking_date = ? AND b.status IN ('pending','approved')
               AND b.start_time < ? AND b.end_time > ?" . ($excludeId ? ' AND b.id <> ' . (int) $excludeId : '') . ' LIMIT 1',
            [$tarunaId, $tarunaId, $date, $end . ':00', $start . ':00']
        );
    }
}
