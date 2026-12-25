<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Undangan rapat (Sekretariat): dosen yang bentrok dengan jam mengajar/menguji tidak dapat diundang. */
class MeetingModel extends AppModel
{
    const STATUSES = array('terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan');

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_meetings WHERE id = ?', array($id));
    }

    /** Daftar undangan (dengan nomor WA) untuk satu rapat. */
    public function invitees(int $meetingId): array
    {
        return $this->rows('SELECT i.*, l.whatsapp FROM cb_meeting_invitees i LEFT JOIN cb_lecturers l ON l.id = i.lecturer_id WHERE i.meeting_id = ? ORDER BY i.id', array($meetingId));
    }

    public function inviteesFor(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (! $ids) {
            return array();
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $out = array();
        foreach ($this->rows("SELECT i.*, l.whatsapp FROM cb_meeting_invitees i LEFT JOIN cb_lecturers l ON l.id = i.lecturer_id WHERE i.meeting_id IN ($in) ORDER BY i.id", $ids) as $r) {
            $out[(int) $r['meeting_id']][] = $r;
        }
        return $out;
    }

    private function where(array $f, array &$b): string
    {
        $w = '1=1';
        $b = array();
        if (! empty($f['from'])) {
            $w .= ' AND m.meet_date >= ?';
            $b[] = $f['from'];
        }
        if (! empty($f['to'])) {
            $w .= ' AND m.meet_date <= ?';
            $b[] = $f['to'];
        }
        if (! empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $w .= ' AND m.status = ?';
            $b[] = $f['status'];
        }
        foreach (preg_split('/\s+/', trim((string) ($f['q'] ?? ''))) ?: array() as $t) {
            if ($t === '') {
                continue;
            }
            $w .= ' AND (m.subject LIKE ? OR m.place LIKE ? OR EXISTS (SELECT 1 FROM cb_meeting_invitees i WHERE i.meeting_id = m.id AND i.lecturer_name LIKE ?))';
            $like = '%' . $t . '%';
            array_push($b, $like, $like, $like);
        }
        return $w;
    }

    public function count(array $f): int
    {
        $b = array();
        $w = $this->where($f, $b);
        return (int) $this->val("SELECT COUNT(*) FROM cb_meetings m WHERE $w", $b);
    }

    public function listing(array $f, int $limit, int $offset): array
    {
        $b = array();
        $w = $this->where($f, $b);
        $b[] = $limit;
        $b[] = $offset;
        return $this->rows("SELECT m.*, (SELECT COUNT(*) FROM cb_meeting_invitees i WHERE i.meeting_id = m.id) AS n_inv FROM cb_meetings m WHERE $w ORDER BY m.meet_date DESC, m.start_time DESC LIMIT ? OFFSET ?", $b);
    }

    /**
     * Dosen yang tidak bisa diundang pada tanggal/jam tertentu.
     * @param array $lecturers daftar [id, name]
     * @return array id dosen => alasan
     */
    public function busy(array $lecturers, string $date, string $start, string $end, int $exceptMeeting = 0): array
    {
        $busy = array();
        if (! $lecturers || $date === '' || $start === '' || $end === '' || $end <= $start) {
            return $busy;
        }
        $byName = array();
        $ids = array();
        foreach ($lecturers as $l) {
            $byName[(string) $l['name']] = (int) $l['id'];
            $ids[] = (int) $l['id'];
        }
        $names = array_keys($byName);
        $inN = implode(',', array_fill(0, count($names), '?'));
        $inI = implode(',', array_fill(0, count($ids), '?'));
        $hm = static function ($a, $b) {
            return substr((string) $a, 0, 5) . '–' . substr((string) $b, 0, 5);
        };
        foreach ($this->rows("SELECT lecturer_name, course_name, start_time, end_time FROM cb_bookings WHERE booking_date = ? AND status IN ('pending','approved','selesai') AND start_time < ? AND end_time > ? AND lecturer_name IN ($inN)", array_merge(array($date, $end, $start), $names)) as $r) {
            $busy[$byName[$r['lecturer_name']]] = 'sedang mengajar ' . ($r['course_name'] ?: '') . ' ' . $hm($r['start_time'], $r['end_time']);
        }
        $b = array_merge(array($date, $end, $start), $ids, $ids, $ids);
        foreach ($this->rows("SELECT * FROM cb_exams WHERE exam_date = ? AND status <> 'batal' AND start_time < ? AND end_time > ? AND (ex1_id IN ($inI) OR ex2_id IN ($inI) OR ex3_id IN ($inI))", $b) as $r) {
            foreach (array(1, 2, 3) as $n) {
                if ($r['ex' . $n . '_id'] && in_array((int) $r['ex' . $n . '_id'], $ids, true) && ! isset($busy[(int) $r['ex' . $n . '_id']])) {
                    $busy[(int) $r['ex' . $n . '_id']] = 'sedang menguji ' . $hm($r['start_time'], $r['end_time']);
                }
            }
        }
        foreach ($this->rows("SELECT i.lecturer_id, m.subject, m.start_time, m.end_time FROM cb_meeting_invitees i JOIN cb_meetings m ON m.id = i.meeting_id WHERE m.meet_date = ? AND m.status <> 'batal' AND m.id <> ? AND m.start_time < ? AND m.end_time > ? AND i.lecturer_id IN ($inI)", array_merge(array($date, $exceptMeeting, $end, $start), $ids)) as $r) {
            if (! isset($busy[(int) $r['lecturer_id']])) {
                $busy[(int) $r['lecturer_id']] = 'sudah diundang rapat lain ' . $hm($r['start_time'], $r['end_time']);
            }
        }
        return $busy;
    }

    /** @param array $inv daftar [id, name] */
    public function save(int $id, array $v, array $inv, string $by): int
    {
        $this->db->trans_start();
        $cols = array($v['subject'], $v['place'], $v['meet_date'], $v['start_time'], $v['end_time'], $v['note'], $v['status']);
        if ($id > 0) {
            $this->exec('UPDATE cb_meetings SET subject=?, place=?, meet_date=?, start_time=?, end_time=?, note=?, status=?, updated_at=? WHERE id=?', array_merge($cols, array(now_dt(), $id)));
            $this->exec('DELETE FROM cb_meeting_invitees WHERE meeting_id = ?', array($id));
        } else {
            $this->exec('INSERT INTO cb_meetings (subject, place, meet_date, start_time, end_time, note, status, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)', array_merge($cols, array($by, now_dt(), now_dt())));
            $id = (int) $this->db->insert_id();
        }
        foreach ($inv as $l) {
            $this->exec('INSERT INTO cb_meeting_invitees (meeting_id, lecturer_id, lecturer_name) VALUES (?,?,?)', array($id, (int) $l['id'], $l['name']));
        }
        $this->db->trans_complete();
        return $id;
    }

    public function setStatus(int $id, string $status): void
    {
        $this->exec('UPDATE cb_meetings SET status = ?, updated_at = ? WHERE id = ?', array($status, now_dt(), $id));
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_meeting_invitees WHERE meeting_id = ?', array($id));
        $this->exec('DELETE FROM cb_meetings WHERE id = ?', array($id));
    }
}
