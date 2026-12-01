<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admins extends Admin_Controller
{
    public function index()
    {
        $am = new AdminModel();
        $me = CbAuth::admin();
        $errors = [];

        if (is_post()) {
            $action = post('action');
            $id = (int) post('id');
            $pass = (string) $this->input->post('password');
            if (PortalSso::enabled() && in_array($action, array('add', 'password'), true)) {
                flash('error', 'Akun admin dikelola dari admin portal (level 91). Tambah akun dan ganti sandi dilakukan di portal.');
                return go('admin/admins');
            }
            if ($action === 'add') {
                $username = post('username');
                $name = post('name');
                if (! preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
                    $errors[] = 'Username 3–30 karakter (huruf, angka, titik, garis bawah).';
                } elseif ($am->usernameTaken($username)) {
                    $errors[] = 'Username sudah dipakai.';
                }
                if ($name === '') {
                    $errors[] = 'Nama wajib diisi.';
                }
                if (strlen($pass) < 8 || strlen($pass) > 64) {
                    $errors[] = 'Password 8–64 karakter.';
                }
                if (! $errors) {
                    $am->create($username, $name, $pass);
                    flash('success', 'Admin "' . $username . '" ditambahkan.');
                    return go('admin/admins');
                }
            } elseif ($action === 'password') {
                if (strlen($pass) < 8 || strlen($pass) > 64) {
                    flash('error', 'Password 8–64 karakter.');
                } elseif (! $am->byId($id)) {
                    flash('error', 'Admin tidak ditemukan.');
                } else {
                    $am->setPassword($id, $pass);
                    flash('success', 'Password admin berhasil diganti.');
                }
                return go('admin/admins');
            } elseif ($action === 'delete') {
                if ($id === (int) $me['id']) {
                    flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
                } elseif ($am->countAll() <= 1) {
                    flash('error', 'Minimal harus ada satu akun admin.');
                } else {
                    $am->remove($id);
                    flash('success', 'Akun admin dihapus.');
                }
                return go('admin/admins');
            }
        }
        return $this->page('admin/admins', ['title' => 'Akun Admin', 'active' => 'admins', 'errors' => $errors, 'admins' => $am->all(), 'admin' => $me]);
    }
}
