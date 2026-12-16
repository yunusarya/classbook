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
            $role = post('role') ?: Roles::ADMIN;
            $target = $id ? $am->byId($id) : null;
            if (PortalSso::enabled() && $action === 'add' && $role === Roles::ADMIN) {
                flash('error', 'Akun admin penuh dikelola dari admin portal (level 91). Di sini hanya dapat menambah akun staf (Akademik / Rumah Tangga).');
                return go('admin/admins');
            }
            if (PortalSso::enabled() && $action === 'password' && (! $target || Roles::of($target) === Roles::ADMIN)) {
                flash('error', 'Sandi akun admin penuh diganti dari portal. Di sini hanya sandi akun staf yang dapat diganti.');
                return go('admin/admins');
            }
            if ($action === 'role') {
                if (! $target || ! Roles::valid($role)) {
                    flash('error', 'Akun atau peran tidak valid.');
                } elseif ($id === (int) $me['id']) {
                    flash('error', 'Peran akun yang sedang digunakan tidak dapat diubah.');
                } elseif (PortalSso::enabled() && $role === Roles::ADMIN) {
                    flash('error', 'Admin penuh dibuat dari portal.');
                } elseif (Roles::of($target) === Roles::ADMIN && $role !== Roles::ADMIN && $am->countFullAdmins() <= 1) {
                    flash('error', 'Minimal harus ada satu admin penuh.');
                } else {
                    $am->setRole($id, $role);
                    flash('success', 'Peran akun diperbarui.');
                }
                return go('admin/admins');
            }
            if ($action === 'perms') {
                if (! $target || Roles::of($target) === Roles::ADMIN) {
                    flash('error', 'Hak akses hanya dapat diatur untuk akun staf.');
                } else {
                    $am->setPerms($id, Roles::cleanPerms($this->input->post('perms')));
                    flash('success', 'Hak akses "' . $target['username'] . '" diperbarui.');
                }
                return go('admin/admins');
            }
            if ($action === 'add') {
                if (! Roles::valid($role)) {
                    $errors[] = 'Peran tidak valid.';
                }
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
                    $am->create($username, $name, $pass, $role, $role === Roles::ADMIN ? null : Roles::cleanPerms($this->input->post('perms')));
                    flash('success', 'Akun "' . $username . '" (' . Roles::label($role) . ') ditambahkan.');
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
                } elseif ($target && Roles::of($target) === Roles::ADMIN && $am->countFullAdmins() <= 1) {
                    flash('error', 'Minimal harus ada satu admin penuh.');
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
