<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fields extends Admin_Controller
{
    public function index()
    {
        $fm = new FieldModel();
        $errors = [];
        $editId = (int) get_str('edit');
        $types = field_type_labels();

        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            if ($action === 'save') {
                $label = post('label');
                $type = post('field_type');
                $options = trim((string) $this->input->post('options'));
                $required = $this->input->post('is_required') !== null ? 1 : 0;
                $active = $this->input->post('is_active') !== null ? 1 : 0;
                $order = (int) post('sort_order');
                if ($label === '' || str_length($label) > 100) {
                    $errors[] = 'Label field wajib diisi (maks. 100 karakter).';
                }
                if (! isset($types[$type])) {
                    $errors[] = 'Tipe field tidak valid.';
                }
                if ($type === 'select' && count(array_filter(preg_split('/\r\n|\r|\n/', $options), 'strlen')) < 2) {
                    $errors[] = 'Field pilihan membutuhkan minimal 2 opsi (satu opsi per baris).';
                }
                if (! $errors) {
                    if ($type !== 'select') {
                        $options = '';
                    }
                    $d = ['label' => $label, 'type' => $type, 'options' => $options !== '' ? $options : null, 'required' => $required, 'active' => $active, 'order' => $order];
                    if ($id) {
                        $fm->update_($id, $d);
                        flash('success', 'Field "' . $label . '" diperbarui.');
                    } else {
                        $base = 'f_' . (slugify($label) ?: 'field');
                        $key = $base;
                        $n = 2;
                        while ($fm->keyExists($key)) {
                            $key = $base . '_' . $n++;
                        }
                        $d['key'] = substr($key, 0, 60);
                        $fm->insert_($d);
                        flash('success', 'Field "' . $label . '" ditambahkan. Field ini kini muncul pada pendaftaran, profil taruna, dan laporan.');
                    }
                    return go('admin/fields');
                }
                $editId = $id;
            } elseif ($action === 'toggle') {
                $fm->toggle($id);
                flash('success', 'Status field diubah.');
                return go('admin/fields');
            } elseif ($action === 'delete') {
                $fm->remove($id);
                flash('success', 'Field dihapus beserta seluruh isiannya.');
                return go('admin/fields');
            }
        }

        $fields = $fm->withUsage();
        $edit = null;
        foreach ($fields as $x) {
            if ($editId && (int) $x['id'] === $editId) {
                $edit = $x;
            }
        }
        $f = [
            'label' => is_post() ? post('label') : ($edit['label'] ?? ''),
            'field_type' => is_post() ? post('field_type') : ($edit['field_type'] ?? 'text'),
            'options' => is_post() ? (string) $this->input->post('options') : ($edit['options'] ?? ''),
            'is_required' => is_post() ? $this->input->post('is_required') !== null : (bool) ($edit['is_required'] ?? false),
            'is_active' => is_post() ? $this->input->post('is_active') !== null : (bool) ($edit['is_active'] ?? true),
            'sort_order' => is_post() ? post('sort_order') : ($edit['sort_order'] ?? count($fields) + 1),
        ];
        return $this->page('admin/fields', ['title' => 'Field Identitas', 'active' => 'fields', 'errors' => $errors, 'fields' => $fields, 'edit' => $edit, 'f' => $f, 'types' => $types]);
    }
}
