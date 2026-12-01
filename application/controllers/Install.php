<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pemasangan awal (sekali pakai). Rute ini hanya terdaftar selama writable/install.lock belum ada,
 * dan menolak membuat admin bila sudah ada admin di basis data.
 */
class Install extends MY_Controller
{
    public function index()
    {
        $this->throttle(15);
        if (is_file(WRITEPATH . 'install.lock')) {
            show_404();
        }
        $db = $this->db;
        try {
            $okdb = $db->conn_id && @$db->query('SELECT 1') !== false;
        } catch (\Throwable $e) {
            $okdb = false;
        }
        if (! $okdb) {
            return $this->page('install/index', ['title' => 'Pemasangan', 'state' => 'nodb', 'errors' => [], 'v' => []]);
        }

        $hasAdmin = false;
        if ($db->table_exists('cb_admins')) {
            $hasAdmin = (new AdminModel())->countAll() > 0;
        }
        if ($hasAdmin) {
            $this->lock();
            return $this->page('install/index', ['title' => 'Pemasangan', 'state' => 'done', 'errors' => [], 'v' => []]);
        }

        $errors = [];
        $v = ['app_name' => 'AMNI ClassBook', 'institution' => 'Universitas Maritim AMNI', 'username' => 'admin', 'name' => 'Administrator'];
        if (is_post()) {
            foreach ($v as $k => $_) {
                $v[$k] = post($k);
            }
            $pass = (string) $this->input->post('password');
            if ($v['app_name'] === '') {
                $errors[] = 'Nama aplikasi wajib diisi.';
            }
            if (! preg_match('/^[A-Za-z0-9_.]{3,30}$/', $v['username'])) {
                $errors[] = 'Username 3–30 karakter (huruf, angka, titik, garis bawah).';
            }
            if ($v['name'] === '') {
                $errors[] = 'Nama admin wajib diisi.';
            }
            if (strlen($pass) < 10 || strlen($pass) > 64) {
                $errors[] = 'Password admin 10–64 karakter.';
            }
            if ($pass !== (string) $this->input->post('password2')) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }
            if (! $errors) {
                try {
                    $this->importSchema($db);
                    (new AdminModel())->create($v['username'], $v['name'], $pass);
                    $sm = new SettingModel();
                    $sm->put('app_name', $v['app_name']);
                    $sm->put('institution', $v['institution']);
                    $this->lock();
                    flash('success', 'Pemasangan selesai. Silakan login sebagai admin.');
                    return go('admin/login');
                } catch (\Throwable $e) {
                    log_message('error', 'install: ' . $e->getMessage());
                    $errors[] = 'Pemasangan gagal. Periksa hak akses basis data (CREATE, ALTER, INSERT) lalu coba lagi.';
                }
            }
        }
        return $this->page('install/index', ['title' => 'Pemasangan', 'state' => 'form', 'errors' => $errors, 'v' => $v]);
    }

    private function importSchema($db): void
    {
        $sql = (string) file_get_contents(APPPATH . 'database/schema.sql');
        $sql = preg_replace('/^\s*--[^\n]*$/m', '', $sql);
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            $stmt = trim($stmt, " \t\r\n;");
            if ($stmt !== '') {
                $db->simple_query($stmt);
            }
        }
    }

    private function lock(): void
    {
        @file_put_contents(WRITEPATH . 'install.lock', 'installed ' . date('c'));
    }
}
