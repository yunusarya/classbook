<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lecturers extends Admin_Controller
{
    public function index()
    {
        $lm = new LecturerModel();
        $errors = [];
        $editId = (int) get_str('edit');
        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $name = LecturerModel::clean(post('name'));
                if (mb_strlen($name) < 3) {
                    $errors[] = 'Nama dosen wajib diisi (minimal 3 karakter, maks. 120).';
                } elseif ($lm->nameTaken($name, $id)) {
                    $errors[] = 'Nama dosen sudah ada dalam daftar.';
                }
                if (! $errors) {
                    $lm->save($id, $name, $this->input->post('is_active') !== null);
                    flash('success', 'Dosen "' . $name . '" disimpan.');
                    return go('admin/lecturers');
                }
                $editId = $id;
            } elseif ($action === 'import') {
                $lines = preg_split('/\R/u', mb_substr((string) $this->input->post('names'), 0, 200000));
                if (count($lines) > 2000) {
                    flash('error', 'Maksimal 2.000 nama sekali impor.');
                } else {
                    [$add, $dup] = $lm->importNames($lines);
                    flash('success', "Impor selesai: $add nama ditambahkan, $dup sudah ada.");
                }
                return go('admin/lecturers');
            } elseif ($action === 'toggle') {
                $row = $lm->byId($id);
                if ($row) {
                    $lm->setActive($id, ! (int) $row['is_active']);
                }
                return go('admin/lecturers' . (post('qs') !== '' ? '?' . ltrim(post('qs'), '?') : ''));
            } elseif ($action === 'delete') {
                $lm->remove($id);
                flash('success', 'Dosen dihapus dari daftar. Booking lama tetap menyimpan nama dosennya.');
                return go('admin/lecturers' . (post('qs') !== '' ? '?' . ltrim(post('qs'), '?') : ''));
            }
        }
        $q = get_str('q');
        $total = $lm->count($q);
        $pg = paginate($total, 25, (int) get_str('page', '1'));
        $edit = $editId ? $lm->byId($editId) : null;
        $f = ['name' => is_post() ? post('name') : ($edit['name'] ?? ''), 'is_active' => is_post() ? ($this->input->post('is_active') !== null) : (! $edit || (int) $edit['is_active'])];
        return $this->page('admin/lecturers', [
            'title' => 'Daftar Dosen', 'active' => 'lecturers', 'errors' => $errors, 'rows' => $lm->list($q, $pg['per'], $pg['offset']),
            'total' => $total, 'pg' => $pg, 'q' => $q, 'edit' => $edit, 'f' => $f, 'curQs' => isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '',
        ]);
    }
}
