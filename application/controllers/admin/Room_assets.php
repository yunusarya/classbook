<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Room_assets extends Admin_Controller
{
    public function index()
    {
        $rm = new RoomModel();
        $am = new RoomAssetModel();
        $roomId = (int) (is_post() ? post('room_id') : get_str('room_id'));
        $room = $rm->byId($roomId);
        if (! $room) {
            flash('error', 'Ruang tidak ditemukan.');
            return go('admin/rooms');
        }
        $errors = [];
        $editId = (int) get_str('edit');
        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $newName = post('new_item');
                $catId = (int) post('catalog_id');
                if ($newName !== '') {
                    $type = post('new_type');
                    $catId = $am->addCatalog(str_cut($newName, 100), in_array($type, $am->catalogTypes(), true) ? $type : '');
                }
                $qty = (int) post('qty');
                $cond = post('condition_status');
                $year = post('year_bought') === '' ? null : (int) post('year_bought');
                if (! $am->catalogById($catId)) {
                    $errors[] = 'Pilih jenis barang atau isi nama barang baru.';
                }
                if ($qty < 1 || $qty > 9999) {
                    $errors[] = 'Jumlah harus 1-9999.';
                }
                if (! in_array($cond, RoomAssetModel::CONDITIONS, true)) {
                    $errors[] = 'Kondisi tidak valid.';
                }
                if ($year !== null && ($year < 1950 || $year > (int) date('Y') + 1)) {
                    $errors[] = 'Tahun tidak valid.';
                }
                if (! $errors) {
                    $am->save($id, $roomId, ['catalog_id' => $catId, 'brand' => str_cut(post('brand'), 60) ?: null, 'qty' => $qty, 'condition' => $cond, 'note' => str_cut(post('note'), 160) ?: null, 'year' => $year]);
                    flash('success', $id ? 'Aset diperbarui.' : 'Aset ditambahkan ke ruang.');
                    return go('admin/room_assets?room_id=' . $roomId);
                }
                $editId = $id;
            } elseif ($action === 'delete') {
                $am->remove($id, $roomId);
                flash('success', 'Aset dihapus dari ruang.');
                return go('admin/room_assets?room_id=' . $roomId);
            }
        }
        $items = $am->forRoom($roomId);
        $edit = null;
        foreach ($items as $it) {
            if ($editId && (int) $it['id'] === $editId) {
                $edit = $it;
            }
        }
        $f = [
            'catalog_id' => is_post() ? (int) post('catalog_id') : (int) ($edit['catalog_id'] ?? 0),
            'brand' => is_post() ? post('brand') : ($edit['brand'] ?? ''),
            'qty' => is_post() ? post('qty') : ($edit['qty'] ?? '1'),
            'condition' => is_post() ? post('condition_status') : ($edit['condition_status'] ?? 'Terpakai'),
            'note' => is_post() ? post('note') : ($edit['note'] ?? ''),
            'year' => is_post() ? post('year_bought') : ($edit['year_bought'] ?? ''),
        ];
        return $this->page('admin/room_assets', ['title' => 'Isi Ruang', 'active' => 'rooms', 'errors' => $errors, 'room' => $room, 'items' => $items, 'edit' => $edit, 'f' => $f, 'catalog' => $am->catalog(), 'types' => $am->catalogTypes()]);
    }
}
