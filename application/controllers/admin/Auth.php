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
        return $this->doLogin(false);
    }

    /** Login akun staf lihat-saja (Akademik / Rumah Tangga); tetap lokal walau SSO portal aktif. */
    public function staf()
    {
        return $this->doLogin(true);
    }

    private function doLogin(bool $staffOnly)
    {
        $this->throttle(15);
        if (CbAuth::admin()) {
            return go(Roles::landing(Roles::current()));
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
                if ($a && $ok && $staffOnly && Roles::of($a) === Roles::ADMIN) {
                    $ok = false; // akun admin penuh tidak login lewat halaman staf
                }
                if ($a && $ok) {
                    CbAuth::cleared($ident);
                    CbAuth::loginAdmin($a);
                    return go(Roles::landing(Roles::of($a), $a));
                }
                CbAuth::failed($ident);
                $error = 'Username atau password salah.';
            }
        }
        return $this->page('auth/admin_login', ['title' => $staffOnly ? 'Login Staf' : 'Login Admin', 'error' => $error, 'username' => $username, 'staf' => $staffOnly]);
    }

    public function logout()
    {
        CbAuth::logoutAdmin();
        if (PortalSso::enabled()) {
            // Jangan 302 langsung ke portal: CSP form-action 'self' memblokir pengalihan lintas-situs dari form POST.
            // Kirim halaman perantara yang berpindah lewat meta refresh (navigasi baru, bukan dari form).
            $u = htmlspecialchars(PortalSso::logoutUrl(), ENT_QUOTES, 'UTF-8');
            $this->output->set_content_type('text/html', 'UTF-8')->set_output(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
                . '<meta http-equiv="refresh" content="0;url=' . $u . '">'
                . '<meta name="robots" content="noindex"><title>Keluar...</title></head>'
                . '<body><p>Anda telah keluar. <a href="' . $u . '">Lanjut ke halaman login</a></p></body></html>'
            );
            return;
        }
        flash('success', 'Anda telah keluar dari panel admin.');
        return go('admin/login');
    }
}
