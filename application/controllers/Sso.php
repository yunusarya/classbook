<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Titik masuk admin dari portal: GET /sso?t=TIKET */
class Sso extends MY_Controller
{
    public function admin()
    {
        if (! PortalSso::enabled()) {
            show_404();
        }
        $r = PortalSso::verify((string) $this->input->get('t'));
        if (is_string($r)) {
            show_error(htmlspecialchars($r, ENT_QUOTES, 'UTF-8') . ' <a href="' . htmlspecialchars(PortalSso::loginUrl(), ENT_QUOTES, 'UTF-8') . '">Kembali ke login portal</a>', 403);
        }
        $am = new AdminModel();
        $username = 'p_' . $r['u'];
        $name = trim((string) ($r['n'] ?? ''));
        $name = mb_substr($name !== '' ? $name : $r['u'], 0, 100);
        $a = $am->byUsername($username);
        if (! $a) {
            // Akun ClassBook dibuat otomatis dari akun portal; sandi acak (tidak bisa dipakai login langsung).
            $am->create($username, $name, bin2hex(random_bytes(24)));
            $a = $am->byUsername($username);
        }
        if (! $a) {
            show_error('Akun admin tidak dapat dibuat.', 500);
        }
        CbAuth::loginAdmin($a);
        return go('admin');
    }
}
