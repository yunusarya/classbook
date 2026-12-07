<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Programs extends Admin_Controller
{
    public function index()
    {
        $pm = new ProgramModel();
        $errors = [];
        $editId = (int) get_str('edit');

        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $name = post('name');
                $order = (int) post('sort_order');
                $active = $this->input->post('is_active') !== null ? 1 : 0;
                if ($name === '' || str_length($name) > 100) {
                    $errors[] = 'Nama kelas wajib diisi (maks. 100 karakter).';
                } elseif ($pm->nameTaken($name, $id)) {
                    $errors[] = 'Program studi "' . $name . '" sudah ada.';
                }
                if (! $errors) {
                    $pm->saveProgram($id, $name, $order, $active);
                    flash('success', 'Program studi "' . $name . '" ' . ($id ? 'diperbarui.' : 'ditambahkan.'));
                    return go('admin/programs');
                }
                $editId = $id;
            } elseif ($action === 'toggle') {
                $pm->toggle($id);
                flash('success', 'Status kelas diubah.');
                return go('admin/programs');
            } elseif ($action === 'delete') {
                $used = $pm->usedBy($id);
                if ($used > 0) {
                    flash('error', 'Program studi tidak dapat dihapus karena dipakai ' . $used . ' taruna. Nonaktifkan saja, atau pindahkan taruna ke kelas lain lebih dulu.');
                } else {
                    $pm->remove($id);
                    flash('success', 'Program studi dihapus.');
                }
                return go('admin/programs');
            }
        }

        $programs = $pm->withCounts();
        $edit = null;
        foreach ($programs as $p) {
            if ($editId && (int) $p['id'] === $editId) {
                $edit = $p;
            }
        }
        $f = [
            'name' => is_post() ? post('name') : ($edit['name'] ?? ''),
            'sort_order' => is_post() ? post('sort_order') : ($edit['sort_order'] ?? count($programs) + 1),
            'is_active' => is_post() ? $this->input->post('is_active') !== null : (bool) ($edit['is_active'] ?? true),
        ];
        return $this->page('admin/programs', ['title' => 'Program Studi', 'active' => 'programs', 'errors' => $errors, 'programs' => $programs, 'edit' => $edit, 'f' => $f]);
    }
}
