<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Buildings extends Admin_Controller
{
    public function index()
    {
        $bm = new BuildingModel();
        $errors = [];
        $editId = (int) get_str('edit');
        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $name = post('name');
                $campus = post('campus');
                if ($campus !== '' && ! in_array($campus, campus_options(), true)) {
                    $errors[] = 'Pilihan kampus tidak valid.';
                }
                if ($name === '' || str_length($name) > 100) {
                    $errors[] = 'Nama gedung wajib diisi (maks. 100 karakter).';
                } elseif ($bm->nameTaken($name, $id)) {
                    $errors[] = 'Nama gedung sudah digunakan.';
                }
                if (! $errors) {
                    $bid = $bm->save($id, $name, $campus !== '' ? $campus : null);
                    $msg = 'Gedung "' . $name . '" disimpan.';
                    if ($this->input->post('apply_campus') !== null) {
                        $n = $bm->applyCampusToRooms($bid, $campus !== '' ? $campus : null);
                        $msg .= ' Kampus diterapkan ke ' . $n . ' ruang.';
                    }
                    flash('success', $msg);
                    return go('admin/buildings');
                }
                $editId = $id;
            } elseif ($action === 'delete') {
                $bm->remove($id);
                flash('success', 'Gedung dihapus. Ruang di dalamnya tetap ada tanpa gedung.');
                return go('admin/buildings');
            }
        }
        $edit = $editId ? $bm->byId($editId) : null;
        $f = [
            'name' => is_post() ? post('name') : ($edit['name'] ?? ''),
            'campus' => is_post() ? post('campus') : ($edit['campus'] ?? ''),
        ];
        return $this->page('admin/buildings', ['title' => 'Gedung', 'active' => 'buildings', 'errors' => $errors, 'rows' => $bm->all(), 'edit' => $edit, 'f' => $f]);
    }
}
