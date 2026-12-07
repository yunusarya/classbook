<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Profil dosen: lihat data sendiri dan ubah username, nomor HP, password. */
class Profile extends Dosen_Controller
{
    public function index()
    {
        $this->throttle(20);
        $me = CbAuth::dosen();
        $lm = new LecturerModel();
        $errors = [];
        if (is_post()) {
            $action = post('action');
            if ($action === 'profile') {
                $username = strtolower(post('username'));
                $wa = normalize_wa(post('whatsapp'));
                if (! LecturerModel::validUsername($username)) {
                    $errors[] = 'Username 4–40 karakter: huruf kecil, angka, titik, garis bawah atau strip.';
                } elseif ($lm->usernameTaken($username, (int) $me['id'])) {
                    $errors[] = 'Username sudah dipakai dosen lain.';
                }
                if ($wa === '') {
                    $errors[] = 'Nomor HP/WhatsApp tidak valid. Contoh: 081234567890.';
                }
                if (! $errors) {
                    $lm->updateProfile((int) $me['id'], $username, $wa);
                    flash('success', 'Profil berhasil diperbarui.');
                    return go('dosen/profile');
                }
            } elseif ($action === 'password') {
                $cur = (string) $this->input->post('current');
                $new = (string) $this->input->post('new');
                $new2 = (string) $this->input->post('new2');
                if (! password_verify($cur, (string) $me['password_hash'])) {
                    $errors[] = 'Password saat ini salah.';
                } elseif ($pe = cb_password_errors($new, (string) $me['username'])) {
                    $errors = array_merge($errors, $pe);
                } elseif ($new !== $new2) {
                    $errors[] = 'Konfirmasi password baru tidak sama.';
                } else {
                    $lm->setPassword((int) $me['id'], $new);
                    $this->session->sess_regenerate(TRUE);
                    flash('success', 'Password berhasil diganti.');
                    return go('dosen/profile');
                }
            }
        }
        $bm = new BookingModel();
        return $this->page('dosen/profile', [
            'title' => 'Profil Saya', 'active' => 'profile', 'me' => $me, 'errors' => $errors,
            'nUpcoming' => $bm->teachingCount($me['name'], 'upcoming'), 'nHistory' => $bm->teachingCount($me['name'], 'history'),
        ]);
    }
}
