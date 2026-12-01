<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    public function login()
    {
        if (PortalSso::enabled()) { // login admin dilakukan di portal (/administrasi)
            return go(PortalSso::loginUrl());
        }
        $this->throttle(15);
        if (CbAuth::admin()) {
            return go('admin');
        }
        $error = '';
        $username = '';
        if (is_post()) {
            $username = post('username');
            $pass = (string) $this->input->post('password');
            $ident = 'admin:' . strtolower($username);
            if ($username === '' || $pass === '') {
                $error = 'Username dan password wajib diisi.';
            } elseif (CbAuth::throttled($ident)) {
                $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
            } else {
                $a = (new AdminModel())->byUsername($username);
                $ok = password_verify($pass, $a['password_hash'] ?? self::DUMMY_HASH);
                if ($a && $ok) {
                    CbAuth::cleared($ident);
                    CbAuth::loginAdmin($a);
                    return go('admin');
                }
                CbAuth::failed($ident);
                $error = 'Username atau password salah.';
            }
        }
        return $this->page('auth/admin_login', ['title' => 'Login Admin', 'error' => $error, 'username' => $username]);
    }

    public function logout()
    {
        CbAuth::logoutAdmin();
        if (PortalSso::enabled()) {
            return go(PortalSso::logoutUrl());
        }
        flash('success', 'Anda telah keluar dari panel admin.');
        return go('admin/login');
    }
}
