<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Login dan logout dosen. */
class Auth extends MY_Controller
{
    const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    public function login()
    {
        $this->throttle(15);
        if (CbAuth::dosen()) {
            return go('dosen');
        }
        $error = '';
        $username = '';
        if (is_post()) {
            $username = strtolower(post('username'));
            $pass = (string) $this->input->post('password');
            $ident = 'dosen:' . $username;
            if ($username === '' || $pass === '') {
                $error = 'Username dan password wajib diisi.';
            } elseif (CbAuth::throttled($ident)) {
                $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
            } else {
                $lm = new LecturerModel();
                $d = $lm->byUsername($username);
                $ok = password_verify($pass, ($d['password_hash'] ?? '') ?: self::DUMMY_HASH);
                if ($d && $ok) {
                    CbAuth::cleared($ident);
                    if (password_needs_rehash($d['password_hash'], PASSWORD_DEFAULT)) {
                        $lm->rehash((int) $d['id'], password_hash($pass, PASSWORD_DEFAULT));
                    }
                    CbAuth::loginDosen($d);
                    return go('dosen');
                }
                CbAuth::failed($ident);
                $error = 'Username atau password salah.';
            }
        }
        return $this->page('dosen/login', ['title' => 'Login Dosen', 'error' => $error, 'username' => $username]);
    }

    public function logout()
    {
        CbAuth::logoutDosen();
        flash('success', 'Anda telah keluar.');
        return go('dosen/login');
    }
}
