<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Profile extends Taruna_Controller
{
    public function index()
    {
        $this->throttle(20);
        $me = CbAuth::taruna();
        $fm = new FieldModel();
        $tm = new TarunaModel();
        $fields = $fm->fields();
        $errors = [];

        if (is_post()) {
            $action = post('action');
            if ($action === 'profile') {
                $semester = (int) post('semester');
                $classGroup = strtoupper(post('class_group'));
                $wa = normalize_wa(post('whatsapp'));
                if (! in_array($semester, semester_options(), true)) {
                    $errors[] = 'Semester tidak valid.';
                }
                if (! class_group_valid($classGroup)) {
                    $errors[] = 'Pilih kelas (A sampai G).';
                }
                if ($wa === '') {
                    $errors[] = 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
                }
                [$cfValues, $cfErrors] = $fm->collect($fields, (array) $this->input->post());
                $errors = array_merge($errors, $cfErrors);
                if (! $errors) {
                    $tm->updateProfile((int) $me['id'], $semester, $wa, $classGroup);
                    $fm->saveValues((int) $me['id'], $cfValues);
                    flash('success', 'Profil berhasil diperbarui.');
                    return go('taruna/profile');
                }
            } elseif ($action === 'password') {
                $cur = (string) $this->input->post('current');
                $new = (string) $this->input->post('new');
                $new2 = (string) $this->input->post('new2');
                if (! password_verify($cur, $me['password_hash'])) {
                    $errors[] = 'Password saat ini salah.';
                } elseif ($pe = cb_password_errors($new, (string) $me['nim'])) {
                    $errors = array_merge($errors, $pe);
                } elseif ($new !== $new2) {
                    $errors[] = 'Konfirmasi password baru tidak sama.';
                } else {
                    $tm->setPassword((int) $me['id'], $new);
                    $this->session->sess_regenerate(TRUE);
                    flash('success', 'Password berhasil diganti.');
                    return go('taruna/profile');
                }
            }
        }
        return $this->page('taruna/profile', [
            'title' => 'Profil Saya', 'active' => 'profile', 'me' => $me, 'fields' => $fields, 'errors' => $errors, 'fv' => $fm->valuesFor((int) $me['id']),
        ]);
    }
}
