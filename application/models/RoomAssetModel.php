<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Daftar aset (isi ruang) dan katalog jenis barang. */
class RoomAssetModel extends AppModel
{
    const CONDITIONS = ['Terpakai', 'Rusak', 'Dipinjam', 'Tidak dipakai'];

    public function catalog(): array
    {
        return $this->rows('SELECT * FROM cb_asset_catalog ORDER BY type, name');
    }

    public function catalogById(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_asset_catalog WHERE id = ?', [$id]);
    }

    public function catalogTypes(): array
    {
        $t = array_column($this->rows("SELECT DISTINCT type FROM cb_asset_catalog WHERE type <> '' ORDER BY type"), 'type');
        return $t ?: ['Elektronik', 'Furniture', 'Perlengkapan', 'Peraga', 'Mesin'];
    }

    public function addCatalog(string $name, string $type): int
    {
        $ex = $this->val('SELECT id FROM cb_asset_catalog WHERE name = ?', [$name]);
        if ($ex) {
            return (int) $ex;
        }
        $this->exec('INSERT INTO cb_asset_catalog (name, type) VALUES (?, ?)', [$name, $type]);
        return (int) $this->db->insert_id();
    }

    public function forRoom(int $roomId): array
    {
        return $this->rows(
            'SELECT a.*, c.name AS item_name, c.type AS item_type FROM cb_room_assets a JOIN cb_asset_catalog c ON c.id = a.catalog_id
             WHERE a.room_id = ? ORDER BY c.type, c.name, a.id',
            [$roomId]
        );
    }

    /** Ringkasan aset per ruang untuk banyak ruang sekaligus: [room_id => [baris...]] */
    public function forRooms(array $roomIds): array
    {
        $roomIds = array_values(array_unique(array_map('intval', $roomIds)));
        if (! $roomIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($roomIds), '?'));
        $out = [];
        foreach ($this->rows(
            "SELECT a.room_id, a.brand, a.qty, a.condition_status, a.note, c.name AS item_name, c.type AS item_type
             FROM cb_room_assets a JOIN cb_asset_catalog c ON c.id = a.catalog_id WHERE a.room_id IN ($in) ORDER BY c.type, c.name, a.id",
            $roomIds
        ) as $r) {
            $out[(int) $r['room_id']][] = $r;
        }
        return $out;
    }

    public function countsByRoom(): array
    {
        $o = [];
        foreach ($this->rows('SELECT room_id, COUNT(*) AS n FROM cb_room_assets GROUP BY room_id') as $r) {
            $o[(int) $r['room_id']] = (int) $r['n'];
        }
        return $o;
    }

    public function byId(int $id): ?array
    {
        return $this->row('SELECT * FROM cb_room_assets WHERE id = ?', [$id]);
    }

    public function save(int $id, int $roomId, array $d): void
    {
        $args = [(int) $d['catalog_id'], $d['brand'], (int) $d['qty'], $d['condition'], $d['note'], $d['year']];
        if ($id) {
            $this->exec('UPDATE cb_room_assets SET catalog_id = ?, brand = ?, qty = ?, condition_status = ?, note = ?, year_bought = ? WHERE id = ? AND room_id = ?', array_merge($args, [$id, $roomId]));
        } else {
            $this->exec('INSERT INTO cb_room_assets (catalog_id, brand, qty, condition_status, note, year_bought, room_id) VALUES (?, ?, ?, ?, ?, ?, ?)', array_merge($args, [$roomId]));
        }
    }

    public function remove(int $id, int $roomId): void
    {
        $this->exec('DELETE FROM cb_room_assets WHERE id = ? AND room_id = ?', [$id, $roomId]);
    }
}
