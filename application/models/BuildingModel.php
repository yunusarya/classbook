<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class BuildingModel extends AppModel
{
    public function all(): array
    {
        return $this->rows('SELECT b.*, (SELECT COUNT(*) FROM rooms r WHERE r.building_id = b.id) AS room_count FROM buildings b ORDER BY b.name');
    }

    public function options(): array
    {
        return $this->rows('SELECT id, name FROM buildings ORDER BY name');
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM buildings WHERE id = ?', [$id]);
    }

    public function nameTaken(string $name, int $exceptId): bool
    {
        return (bool) $this->val('SELECT id FROM buildings WHERE name = ? AND id <> ?', [$name, $exceptId]);
    }

    public function save(int $id, string $name, ?string $campus): int
    {
        if ($id) {
            $this->exec('UPDATE buildings SET name = ?, campus = ? WHERE id = ?', [$name, $campus, $id]);
            return $id;
        }
        $this->exec('INSERT INTO buildings (name, campus) VALUES (?, ?)', [$name, $campus]);
        return (int) $this->db->insert_id();
    }

    /** Terapkan kampus gedung ke semua ruangnya. */
    public function applyCampusToRooms(int $id, ?string $campus): int
    {
        return $this->exec('UPDATE rooms SET campus = ? WHERE building_id = ?', [$campus, $id]);
    }

    public function remove(int $id): void
    {
        $this->exec('UPDATE rooms SET building_id = NULL WHERE building_id = ?', [$id]);
        $this->exec('DELETE FROM buildings WHERE id = ?', [$id]);
    }
}
