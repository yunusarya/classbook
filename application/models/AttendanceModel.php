<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Kehadiran dosen pada booking yang disetujui (dicek oleh admin) dan rekap bulanan. */
class AttendanceModel extends AppModel
{
    const STATUSES = ['hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir', 'diganti' => 'Diganti hari lain'];
    /** Pilihan untuk taruna: kunci status => label. */
    const TARUNA_CHOICES = ['hadir' => 'Dosen masuk', 'tidak_hadir' => 'Dosen tidak masuk', 'diganti' => 'Diganti hari lain'];

    /** Bobot sesi: kelas gabungan N kelas dihitung N kali (misal Nautika F + G = 2 kehadiran). */
    const W = "(CASE WHEN is_combined = 1 AND combined_label IS NOT NULL AND combined_label <> '' THEN 1 + (CHAR_LENGTH(combined_label) - CHAR_LENGTH(REPLACE(combined_label, ' + ', ''))) / 3 ELSE 1 END)";

    public static function label(?string $s): string
    {
        return $s === null || $s === '' ? 'Belum dicek' : (self::STATUSES[$s] ?? 'Belum dicek');
    }

    /** Jadwal berdosen pada satu tanggal (booking disetujui). */
    public function forDate(string $date): array
    {
        return self::expandCombined($this->rows(
            "SELECT b.id, b.code, b.start_time, b.end_time, b.lecturer_name, b.course_name, b.campus, b.attendance, b.attendance_note, b.attendance_at, b.attendance_source, b.replacement_date, b.status, b.booking_date, b.taruna_id, b.is_combined, b.combined_label, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, t.class_group, p.name AS program_name, (SELECT l.whatsapp FROM cb_lecturers l WHERE l.name = b.lecturer_name LIMIT 1) AS lecturer_wa
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id LEFT JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE b.booking_date = ? AND b.status IN ('approved','selesai') AND b.lecturer_name IS NOT NULL AND b.lecturer_name <> ''
             ORDER BY b.start_time, r.name",
            [$date]
        ));
    }

    /** Kelas gabungan dipecah: satu baris per kelas (dosen dihitung sebanyak kelas yang digabung). */
    public static function expandCombined(array $list): array
    {
        $out = array();
        foreach ($list as $r) {
            $parts = (! empty($r['is_combined']) && (string) ($r['combined_label'] ?? '') !== '') ? explode(' + ', (string) $r['combined_label']) : array();
            if (count($parts) > 1) {
                foreach ($parts as $i => $one) {
                    $x = $r;
                    $x['combined_label'] = $one;
                    $x['gab_info'] = ($i + 1) . '/' . count($parts);
                    $out[] = $x;
                }
            } else {
                $out[] = $r;
            }
        }
        return $out;
    }

    public function find(int $id): ?array
    {
        return $this->row("SELECT id, booking_date FROM cb_bookings WHERE id = ? AND status IN ('approved','selesai')", [$id]);
    }

    public function set(int $id, ?string $status, string $note, int $adminId): void
    {
        if ($status === null) {
            $this->exec('UPDATE cb_bookings SET attendance = NULL, attendance_note = NULL, attendance_by = NULL, attendance_at = NULL, attendance_source = NULL, replacement_date = NULL WHERE id = ?', [$id]);
            return;
        }
        $this->exec(
            "UPDATE cb_bookings SET attendance = ?, attendance_note = ?, attendance_by = ?, attendance_at = ?, attendance_source = 'admin' WHERE id = ?",
            [$status, $note !== '' ? mb_substr($note, 0, 160) : null, $adminId, now_dt(), $id]
        );
    }

    /** Tandai Hadir untuk semua jadwal yang belum dicek pada tanggal itu. */
    public function markAllPresent(string $date, int $adminId): int
    {
        return $this->exec(
            "UPDATE cb_bookings SET attendance = 'hadir', attendance_by = ?, attendance_at = ?, attendance_source = 'admin'
             WHERE booking_date = ? AND status IN ('approved','selesai') AND lecturer_name IS NOT NULL AND lecturer_name <> '' AND attendance IS NULL",
            [$adminId, now_dt(), $date]
        );
    }

    public static function validMonth(string $m): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m');
    }

    /** Rekap per dosen untuk satu bulan. */
    public function recap(string $month): array
    {
        return $this->recapRange($month . '-01', date('Y-m-t', strtotime($month . '-01')));
    }

    /** Rekap per dosen untuk rentang tanggal (termasuk batas). */
    public function recapRange(string $from, string $to): array
    {
        return $this->rows(
            "SELECT lecturer_name AS name, SUM(" . self::W . ") AS sessions,
                    COALESCE(SUM((attendance = 'hadir') * " . self::W . "), 0) AS hadir, COALESCE(SUM((attendance = 'tidak_hadir') * " . self::W . "), 0) AS tidak, COALESCE(SUM((attendance = 'diganti') * " . self::W . "), 0) AS diganti, COALESCE(SUM((attendance IS NULL) * " . self::W . "), 0) AS belum,
                    COUNT(DISTINCT CASE WHEN attendance = 'hadir' THEN booking_date END) AS hari_hadir,
                    COUNT(DISTINCT course_name) AS matkul,
                    ROUND(SUM(CASE WHEN attendance = 'hadir' THEN TIME_TO_SEC(TIMEDIFF(end_time, start_time)) ELSE 0 END) / 3600, 1) AS jam_hadir,
                    ROUND(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))) / 3600, 1) AS jam_jadwal
             FROM cb_bookings WHERE booking_date BETWEEN ? AND ? AND status IN ('approved','selesai') AND lecturer_name IS NOT NULL AND lecturer_name <> ''
             GROUP BY lecturer_name ORDER BY lecturer_name",
            [$from, $to]
        );
    }

    /** Rincian sesi satu dosen pada satu bulan. */
    public function detail(string $month, string $name): array
    {
        return $this->detailRange($month . '-01', date('Y-m-t', strtotime($month . '-01')), $name);
    }

    /** Riwayat mengajar pada rentang tanggal; $name kosong = semua dosen. Lengkap dengan kelas dan ketua kelas. */
    public function detailRange(string $from, string $to, string $name = '', string $status = ''): array
    {
        $w = $name !== '' ? ' AND b.lecturer_name = ?' : '';
        if ($status === 'belum') {
            $w .= ' AND b.attendance IS NULL';
        } elseif (isset(self::STATUSES[$status])) {
            $w .= " AND b.attendance = '" . $status . "'";
        }
        $args = $name !== '' ? [$from, $to, $name] : [$from, $to];
        $list = $this->rows(
            "SELECT b.id, b.booking_date, b.start_time, b.end_time, b.lecturer_name, b.course_name, b.campus, b.attendance, b.attendance_note, b.attendance_source, b.replacement_date,
                    b.is_combined, b.combined_label, r.name AS room_name, t.name AS taruna_name, t.nim, t.whatsapp, t.semester, t.class_group, p.name AS program_name
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id JOIN cb_taruna t ON t.id = b.taruna_id LEFT JOIN cb_programs p ON p.id = t.program_id
             WHERE b.booking_date BETWEEN ? AND ? AND b.status IN ('approved','selesai') AND b.lecturer_name IS NOT NULL AND b.lecturer_name <> ''$w
             ORDER BY b.lecturer_name, b.booking_date, b.start_time",
            $args
        );
        return self::expandCombined($list);
    }

    /** Kelas yang diajar: label gabungan, atau prodi/semester/kelas taruna pemesan. */
    public static function kelasLabel(array $d): string
    {
        if (! empty($d['is_combined']) && ! empty($d['combined_label'])) {
            return 'Gabungan' . (! empty($d['gab_info']) ? ' ' . $d['gab_info'] : '') . ': ' . $d['combined_label'];
        }
        return trim(($d['program_name'] ?? '-') . (! empty($d['semester']) ? ' · Sem. ' . (int) $d['semester'] : '') . (! empty($d['class_group']) ? ' · Kelas ' . $d['class_group'] : ''));
    }

    // ---------- Pelaporan oleh taruna ----------

    public static function required(): bool
    {
        return setting('attendance_required', '1') === '1';
    }

    private static function fromDate(): string
    {
        $d = (string) setting('attendance_required_from', date('Y-m-d'));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : date('Y-m-d');
    }

    /** Kelas yang sudah dimulai dan belum dilaporkan kehadiran dosennya oleh taruna ini. */
    public function tarunaPending(int $tid): array
    {
        if (! self::required()) {
            return [];
        }
        $now = new DateTime('now');
        return $this->rows(
            "SELECT b.id, b.code, b.booking_date, b.start_time, b.end_time, b.lecturer_name, b.course_name, b.campus, r.name AS room_name,
                    (b.booking_date < ? OR (b.booking_date = ? AND b.end_time <= ?)) AS ended
             FROM cb_bookings b JOIN cb_rooms r ON r.id = b.room_id
             WHERE b.taruna_id = ? AND b.status = 'approved' AND b.attendance IS NULL AND b.lecturer_name IS NOT NULL AND b.lecturer_name <> ''
               AND b.booking_date >= ? AND (b.booking_date < ? OR (b.booking_date = ? AND b.start_time <= ?))
             ORDER BY b.booking_date, b.start_time",
            [$now->format('Y-m-d'), $now->format('Y-m-d'), $now->format('H:i:s'), $tid, self::fromDate(), $now->format('Y-m-d'), $now->format('Y-m-d'), $now->format('H:i:s')]
        );
    }

    /** Tanggal booking tertua yang sudah selesai namun belum dilaporkan (penahan booking baru), atau null. */
    public function tarunaBlockDate(int $tid): ?string
    {
        $min = null;
        foreach ($this->tarunaPending($tid) as $r) {
            if ((int) $r['ended'] === 1 && ($min === null || $r['booking_date'] < $min)) {
                $min = $r['booking_date'];
            }
        }
        return $min;
    }

    public function tarunaCountPending(int $tid): int
    {
        return count($this->tarunaPending($tid));
    }

    /**
     * Simpan laporan taruna. Tidak masuk / diganti => booking langsung Selesai dan ruang dibuka untuk taruna lain.
     * @return string|null pesan kesalahan, atau null bila berhasil
     */
    public function tarunaReport(int $bookingId, int $tid, string $status, string $note, string $replDate): ?string
    {
        if (! isset(self::STATUSES[$status])) {
            return 'Pilih salah satu: dosen masuk, tidak masuk, atau diganti hari lain.';
        }
        $row = null;
        foreach ($this->tarunaPending($tid) as $r) {
            if ((int) $r['id'] === $bookingId) {
                $row = $r;
            }
        }
        if (! $row) {
            return 'Kelas tidak ditemukan, belum dimulai, atau kehadirannya sudah dilaporkan.';
        }
        $repl = null;
        if ($status === 'diganti' && $replDate !== '') {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $replDate) || strtotime($replDate) === false) {
                return 'Tanggal pengganti tidak valid.';
            }
            $repl = $replDate;
        }
        if ($status === 'tidak_hadir' && trim($note) === '') {
            return 'Isi catatan singkat (alasan/keterangan) bila dosen tidak masuk.';
        }
        $note = mb_substr(trim($note), 0, 160);
        $this->exec(
            "UPDATE cb_bookings SET attendance = ?, attendance_note = ?, attendance_at = ?, attendance_source = 'taruna', attendance_by = NULL, replacement_date = ? WHERE id = ? AND taruna_id = ? AND attendance IS NULL",
            [$status, $note !== '' ? $note : null, now_dt(), $repl, $bookingId, $tid]
        );
        if ($status !== 'hadir') {
            $this->exec("UPDATE cb_bookings SET status = 'selesai', updated_at = ? WHERE id = ? AND taruna_id = ? AND status = 'approved'", [now_dt(), $bookingId, $tid]);
        }
        return null;
    }
}
