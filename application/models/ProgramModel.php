<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class ProgramModel extends AppModel
{

    public function active(): array
    {
        return $this->rows('SELECT * FROM cb_programs WHERE is_active = 1 ORDER BY sort_order, name');
    }

    public function programName(int $id): string
    {
        return (string) $this->val('SELECT name FROM cb_programs WHERE id = ?', [$id]);
    }

    public function options(): array
    {
        return $this->rows('SELECT id, name FROM cb_programs ORDER BY sort_order, name');
    }

    public function forAdminForm(): array
    {
        return $this->rows('SELECT * FROM cb_programs ORDER BY is_active DESC, sort_order, name');
    }

    public function activeExists(int $id): bool
    {
        return (bool) $this->val('SELECT id FROM cb_programs WHERE id = ? AND is_active = 1', [$id]);
    }

    public function withCounts(): array
    {
        return $this->rows('SELECT p.*, (SELECT COUNT(*) FROM cb_taruna t WHERE t.program_id = p.id) AS taruna_count FROM cb_programs p ORDER BY p.sort_order, p.name');
    }

    public function nameTaken(string $name, int $exceptId): bool
    {
        return (bool) $this->val('SELECT id FROM cb_programs WHERE name = ? AND id <> ?', [$name, $exceptId]);
    }

    public function saveProgram(int $id, string $name, int $order, int $active): void
    {
        if ($id) {
            $this->exec('UPDATE cb_programs SET name = ?, sort_order = ?, is_active = ? WHERE id = ?', [$name, $order, $active, $id]);
        } else {
            $this->exec('INSERT INTO cb_programs (name, sort_order, is_active) VALUES (?, ?, ?)', [$name, $order, $active]);
        }
    }

    public function toggle(int $id): void
    {
        $this->exec('UPDATE cb_programs SET is_active = 1 - is_active WHERE id = ?', [$id]);
    }

    public function usedBy(int $id): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM cb_taruna WHERE program_id = ?', [$id]);
    }

    public function remove(int $id): void
    {
        $this->exec('DELETE FROM cb_programs WHERE id = ?', [$id]);
    }
}
