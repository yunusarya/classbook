<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Jadwal ujian / sidang (dikelola PPK). */
class ExamModel extends AppModel
{
    const ROOMS = array(1 => 'Ruang Ujian 1', 2 => 'Ruang Ujian 2', 3 => 'Ruang Ujian 3');
    const STATUSES = array('terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan');

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_exams WHERE id = ?', array($id));
    }

    /** Baris dengan nomor WA dosen penguji (untuk daftar & tombol WA). */
    private function select(): string
    {
        return 'SELECT e.*, l1.whatsapp AS ex1_wa, l2.whatsapp AS ex2_wa, l3.whatsapp AS ex3_wa
                FROM cb_exams e LEFT JOIN cb_lecturers l1 ON l1.id = e.ex1_id LEFT JOIN cb_lecturers l2 ON l2.id = e.ex2_id LEFT JOIN cb_lecturers l3 ON l3.id = e.ex3_id';
    }

    public function withWa(int $id): ?array
    {
        return $this->row($this->select() . ' WHERE e.id = ?', array($id));
    }

    private function where(array $f, array &$b): string
    {
        $w = '1=1';
        $b = array();
        if (! empty($f['from'])) {
            $w .= ' AND e.exam_date >= ?';
            $b[] = $f['from'];
        }
        if (! empty($f['to'])) {
            $w .= ' AND e.exam_date <= ?';
            $b[] = $f['to'];
        }
        if (! empty($f['program'])) {
            $w .= ' AND e.program_id = ?';
            $b[] = (int) $f['program'];
        }
        if (! empty($f['room'])) {
            $w .= ' AND e.room = ?';
            $b[] = (int) $f['room'];
        }
        if (! empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $w .= ' AND e.status = ?';
            $b[] = $f['status'];
        }
        foreach (preg_split('/\s+/', trim((string) ($f['q'] ?? ''))) ?: array() as $t) {
            if ($t === '') {
                continue;
            }
            $w .= ' AND (e.student_name LIKE ? OR e.nim LIKE ? OR e.title LIKE ? OR e.ex1_name LIKE ? OR e.ex2_name LIKE ? OR e.ex3_name LIKE ?)';
            $like = '%' . $t . '%';
            array_push($b, $like, $like, $like, $like, $like, $like);
        }
        return $w;
    }

    public function count(array $f): int
    {
        $b = array();
        $w = $this->where($f, $b);
        return (int) $this->val("SELECT COUNT(*) FROM cb_exams e WHERE $w", $b);
    }

    public function listing(array $f, int $limit, int $offset): array
    {
        $b = array();
        $w = $this->where($f, $b);
        $b[] = $limit;
        $b[] = $offset;
        return $this->rows($this->select() . " WHERE $w ORDER BY e.exam_date DESC, e.start_time DESC, e.room LIMIT ? OFFSET ?", $b);
    }

    public function onDate(string $date): array
    {
        return $this->rows("SELECT * FROM cb_exams WHERE exam_date = ? AND status <> 'batal' ORDER BY start_time", array($date));
    }

    /** Ruang bentrok pada jam yang beririsan (selain yang dibatalkan). */
    public function roomBusy(int $room, string $date, string $start, string $end, int $exceptId): ?array
    {
        return $this->row("SELECT * FROM cb_exams WHERE room = ? AND exam_date = ? AND status <> 'batal' AND id <> ? AND start_time < ? AND end_time > ? LIMIT 1", array($room, $date, $exceptId, $end, $start));
    }

    /** Dosen yang sudah menguji pada jam beririsan. */
    public function examinerBusy(array $lecturerIds, string $date, string $start, string $end, int $exceptId): ?array
    {
        $ids = array_values(array_filter(array_map('intval', $lecturerIds)));
        if (! $ids) {
            return null;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $b = array_merge(array($date, $exceptId, $end, $start), $ids, $ids, $ids);
        return $this->row("SELECT * FROM cb_exams WHERE exam_date = ? AND status <> 'batal' AND id <> ? AND start_time < ? AND end_time > ? AND (ex1_id IN ($in) OR ex2_id IN ($in) OR ex3_id IN ($in)) LIMIT 1", $b);
    }

    public function save(int $id, array $v, string $by): int
    {
        $cols = array($v['student_name'], $v['nim'], $v['student_wa'], $v['program_id'], $v['program_name'], $v['title'], $v['room'], $v['exam_date'], $v['start_time'], $v['end_time'],
            $v['ex1_id'], $v['ex1_name'], $v['ex2_id'], $v['ex2_name'], $v['ex3_id'], $v['ex3_name'], $v['status']);
        if ($id > 0) {
            $this->exec('UPDATE cb_exams SET student_name=?, nim=?, student_wa=?, program_id=?, program_name=?, title=?, room=?, exam_date=?, start_time=?, end_time=?, ex1_id=?, ex1_name=?, ex2_id=?, ex2_name=?, ex3_id=?, ex3_name=?, status=?, updated_at=? WHERE id=?', array_merge($cols, array(now_dt(), $id)));
            return $id;
        }
        $this->exec('INSERT INTO cb_exams (student_name, nim, student_wa, program_id, program_name, title, room, exam_date, start_time, end_time, ex1_id, ex1_name, ex2_id, ex2_name, ex3_id, ex3_name, status, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($cols, array($by, now_dt(), now_dt())));
        return (int) $this->db->insert_id();
    }

    public function setStatus(int $id, string $status): void
    {
        $this->exec('UPDATE cb_exams SET status = ?, updated_at = ? WHERE id = ?', array($status, now_dt(), $id));
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_exams WHERE id = ?', array($id));
    }

    /** Data dashboard analitik; $from kosong = seluruh waktu. */
    public function stats(string $from): array
    {
        $w = "status <> 'batal'" . ($from !== '' ? ' AND exam_date >= ?' : '');
        $b = $from !== '' ? array($from) : array();
        $o = array();
        $o['total'] = (int) $this->val("SELECT COUNT(*) FROM cb_exams WHERE $w", $b);
        $o['today'] = (int) $this->val("SELECT COUNT(*) FROM cb_exams WHERE status <> 'batal' AND exam_date = CURDATE()");
        $o['upcoming'] = (int) $this->val("SELECT COUNT(*) FROM cb_exams WHERE status = 'terjadwal' AND exam_date >= CURDATE() AND exam_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
        $o['done'] = (int) $this->val("SELECT COUNT(*) FROM cb_exams WHERE status = 'selesai'" . ($from !== '' ? ' AND exam_date >= ?' : ''), $b);
        $o['cancelled'] = (int) $this->val("SELECT COUNT(*) FROM cb_exams WHERE status = 'batal'" . ($from !== '' ? ' AND exam_date >= ?' : ''), $b);
        $o['hours'] = round((float) $this->val("SELECT COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))),0)/3600 FROM cb_exams WHERE $w", $b), 1);
        $o['byProgram'] = $this->rows("SELECT COALESCE(program_name,'-') AS label, COUNT(*) AS n FROM cb_exams WHERE $w GROUP BY program_name ORDER BY n DESC", $b);
        $o['byRoom'] = $this->rows("SELECT room AS label, COUNT(*) AS n, ROUND(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)))/3600,1) AS hrs FROM cb_exams WHERE $w GROUP BY room ORDER BY room", $b);
        $o['byMonth'] = $this->rows("SELECT DATE_FORMAT(exam_date,'%Y-%m') AS label, COUNT(*) AS n FROM cb_exams WHERE $w GROUP BY label ORDER BY label", $b);
        $o['byHour'] = $this->rows("SELECT HOUR(start_time) AS label, COUNT(*) AS n FROM cb_exams WHERE $w GROUP BY label ORDER BY label", $b);
        $o['examiners'] = $this->rows(
            "SELECT name AS label, COUNT(*) AS n FROM (
               SELECT ex1_name AS name FROM cb_exams WHERE $w AND ex1_name IS NOT NULL
               UNION ALL SELECT ex2_name FROM cb_exams WHERE $w AND ex2_name IS NOT NULL
               UNION ALL SELECT ex3_name FROM cb_exams WHERE $w AND ex3_name IS NOT NULL) x GROUP BY name ORDER BY n DESC, name LIMIT 8",
            array_merge($b, $b, $b)
        );
        $o['next'] = $this->rows("SELECT * FROM cb_exams WHERE status = 'terjadwal' AND exam_date >= CURDATE() ORDER BY exam_date, start_time LIMIT 6");
        return $o;
    }
}
