<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class RoomModel extends AppModel
{

    public function activeById(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_rooms WHERE id = ? AND is_active = 1', [$id]);
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_rooms WHERE id = ?', [$id]);
    }

    public function activeList(?int $onlyId = null): array
    {
        if ($onlyId) {
            return $this->rows('SELECT * FROM cb_rooms WHERE is_active = 1 AND id = ? ORDER BY name', [$onlyId]);
        }
        return $this->rows('SELECT * FROM cb_rooms WHERE is_active = 1 ORDER BY name');
    }

    public function activeForCampus(string $campus): array
    {
        if ($campus === '') {
            return $this->activeList();
        }
        return $this->rows("SELECT * FROM cb_rooms WHERE is_active = 1 AND (campus = ? OR campus IS NULL OR campus = '') ORDER BY name", [$campus]);
    }

    public function options(): array
    {
        return $this->rows('SELECT id, name FROM cb_rooms ORDER BY name');
    }

    public function forAdminForm(): array
    {
        return $this->rows('SELECT * FROM cb_rooms ORDER BY is_active DESC, name');
    }

    public function countActive(): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_rooms WHERE is_active = 1');
    }

    /** Daftar ruang admin dengan filter (q, building_id, status: active|inactive). */
    public function withStats(string $q = '', int $buildingId = 0, string $status = ''): array
    {
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $w[] = '(r.name LIKE ? OR r.code LIKE ?)';
            array_push($p, $like, $like);
        }
        if ($buildingId > 0) {
            $w[] = 'r.building_id = ?';
            $p[] = $buildingId;
        } elseif ($buildingId === -1) {
            $w[] = 'r.building_id IS NULL';
        }
        if ($status === 'active' || $status === 'inactive') {
            $w[] = 'r.is_active = ?';
            $p[] = $status === 'active' ? 1 : 0;
        }
        return $this->rows(
            "SELECT r.*, bd.name AS building_name,
                    (SELECT COUNT(*) FROM cb_room_assets ra WHERE ra.room_id = r.id) AS asset_count,
                    (SELECT COUNT(*) FROM cb_bookings b WHERE b.room_id = r.id) AS total_bookings,
                    (SELECT COUNT(*) FROM cb_bookings b WHERE b.room_id = r.id AND b.status IN ('pending','approved') AND b.booking_date >= CURDATE()) AS upcoming
             FROM cb_rooms r LEFT JOIN cb_buildings bd ON bd.id = r.building_id WHERE " . implode(' AND ', $w) . ' ORDER BY r.is_active DESC, bd.name, r.name',
            $p
        );
    }

    public function nameTaken(string $name, int $exceptId): bool
    {
        return (bool) $this->val('SELECT id FROM cb_rooms WHERE name = ? AND id <> ?', [$name, $exceptId]);
    }

    public function saveRoom(int $id, array $d): void
    {
        $args = [$d['name'], $d['floor'], $d['capacity'], $d['facilities'], $d['campus'], $d['active'], $d['code'], $d['building_id']];
        if ($id) {
            $this->exec('UPDATE cb_rooms SET name = ?, floor = ?, capacity = ?, facilities = ?, campus = ?, is_active = ?, code = ?, building_id = ? WHERE id = ?', array_merge($args, [$id]));
        } else {
            $this->exec('INSERT INTO cb_rooms (name, floor, capacity, facilities, campus, is_active, code, building_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($args, [now_dt()]));
        }
    }

    public function toggle(int $id): void
    {
        $this->exec('UPDATE cb_rooms SET is_active = 1 - is_active WHERE id = ?', [$id]);
    }

    public function bookingCount(int $id): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_bookings WHERE room_id = ?', [$id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_rooms WHERE id = ?', [$id]);
    }
}
