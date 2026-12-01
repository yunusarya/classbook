<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Rooms extends Admin_Controller
{
    public function index()
    {
        $rm = new RoomModel();
        $bm = new BuildingModel();
        $buildings = $bm->options();
        $validB = array_map('intval', array_column($buildings, 'id'));
        $errors = [];
        $editId = (int) get_str('edit');

        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $name = post('name');
                $floor = post('floor') === '' ? null : (int) post('floor');
                $capacity = max(0, (int) post('capacity'));
                $fac = post('facilities');
                $campusR = post('campus');
                $code = str_cut(post('code'), 30);
                $buildingId = (int) post('building_id');
                if ($buildingId && ! in_array($buildingId, $validB, true)) {
                    $errors[] = 'Gedung tidak valid.';
                }
                $active = $this->input->post('is_active') !== null ? 1 : 0;
                if ($campusR !== '' && ! in_array($campusR, campus_options(), true)) {
                    $errors[] = 'Pilihan kampus tidak valid.';
                }
                if ($name === '' || str_length($name) > 100) {
                    $errors[] = 'Nama ruang wajib diisi (maks. 100 karakter).';
                } elseif ($rm->nameTaken($name, $id)) {
                    $errors[] = 'Nama ruang "' . $name . '" sudah digunakan.';
                }
                if (! $errors) {
                    $rm->saveRoom($id, ['name' => $name, 'floor' => $floor, 'capacity' => $capacity, 'facilities' => $fac !== '' ? str_cut($fac, 255) : null, 'campus' => $campusR !== '' ? $campusR : null, 'active' => $active, 'code' => $code !== '' ? $code : null, 'building_id' => $buildingId ?: null]);
                    flash('success', 'Ruang "' . $name . '" ' . ($id ? 'diperbarui.' : 'ditambahkan.'));
                    return go('admin/rooms');
                }
                $editId = $id;
            } elseif ($action === 'toggle') {
                $rm->toggle($id);
                flash('success', 'Status ruang diubah.');
                return go('admin/rooms');
            } elseif ($action === 'delete') {
                $used = $rm->bookingCount($id);
                if ($used > 0) {
                    flash('error', 'Ruang tidak dapat dihapus karena memiliki ' . $used . ' riwayat booking. Nonaktifkan saja agar riwayat laporan tetap utuh.');
                } else {
                    $rm->remove($id);
                    flash('success', 'Ruang dihapus.');
                }
                return go('admin/rooms');
            }
        }

        $fq = get_str('q');
        $fb = get_str('building') === 'none' ? -1 : (int) get_str('building');
        $fs = get_str('status');
        $rooms = $rm->withStats($fq, $fb, $fs);
        $editRow = $editId ? $rm->byId($editId) : null;
        $edit = $editRow;
        $f = [
            'name' => is_post() ? post('name') : ($edit['name'] ?? ''),
            'floor' => is_post() ? post('floor') : ($edit['floor'] ?? ''),
            'capacity' => is_post() ? post('capacity') : ($edit['capacity'] ?? '0'),
            'facilities' => is_post() ? post('facilities') : ($edit['facilities'] ?? ''),
            'campus' => is_post() ? post('campus') : ($edit['campus'] ?? ''),
            'code' => is_post() ? post('code') : ($edit['code'] ?? ''),
            'building_id' => is_post() ? (int) post('building_id') : (int) ($edit['building_id'] ?? 0),
            'is_active' => is_post() ? $this->input->post('is_active') !== null : (bool) ($edit['is_active'] ?? true),
        ];
        return $this->page('admin/rooms', ['title' => 'Ruang Kelas', 'active' => 'rooms', 'errors' => $errors, 'rooms' => $rooms, 'edit' => $edit, 'f' => $f, 'buildings' => $buildings, 'flt' => ['q' => $fq, 'building' => get_str('building'), 'status' => $fs]]);
    }
}
