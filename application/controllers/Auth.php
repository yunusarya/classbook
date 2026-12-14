<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Login, pendaftaran, dan logout taruna. */
class Auth extends MY_Controller
{
    /** Hash palsu agar waktu respons sama baik NIM ada maupun tidak (anti user-enumeration). */
    const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    public function login()
    {
        $this->throttle(15);
        if (CbAuth::taruna()) {
            return go('taruna');
        }
        $error = '';
        $nim = '';
        $next = safe_next(get_str('next', post('next')));
        if (is_post()) {
            $nim = strtoupper(post('nim'));
            $pass = (string) $this->input->post('password');
            $ident = 'taruna:' . strtolower($nim);
            $model = new TarunaModel();
            if ($nim === '' || $pass === '') {
                $error = 'NIM dan password wajib diisi.';
            } elseif (CbAuth::throttled($ident)) {
                $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
            } else {
                $t = $model->byNim($nim);
                $ok = password_verify($pass, $t['password_hash'] ?? self::DUMMY_HASH);
                if ($t && $ok && $t['is_active']) {
                    CbAuth::cleared($ident);
                    if (password_needs_rehash($t['password_hash'], PASSWORD_DEFAULT)) {
                        $model->rehash((int) $t['id'], password_hash($pass, PASSWORD_DEFAULT));
                    }
                    CbAuth::loginTaruna($t);
                    return go($next !== '' ? $next : 'taruna');
                }
                CbAuth::failed($ident);
                $error = ($t && $ok && ! $t['is_active']) ? 'Akun Anda dinonaktifkan. Hubungi admin.' : 'NIM atau password salah.';
            }
        }
        return $this->page('auth/login', ['title' => 'Login Taruna', 'error' => $error, 'nim' => $nim, 'next' => $next]);
    }

    /** Lupa password: masukkan NIM, tautan reset dikirim ke WhatsApp yang terdaftar. Respons selalu sama (anti user-enumeration). */
    public function forgot()
    {
        $this->throttle(6);
        if (CbAuth::taruna()) {
            return go('taruna');
        }
        $error = '';
        $sent = false;
        $nim = '';
        if (is_post()) {
            $nim = strtoupper(post('nim'));
            if (! WaCloud::resetEnabled()) {
                $error = 'Pengiriman reset lewat WhatsApp belum diaktifkan. Hubungi admin untuk reset password.';
            } elseif (! preg_match('/^[A-Z0-9.\-]{4,30}$/', $nim)) {
                $error = 'Masukkan NIM yang valid.';
            } else {
                $sent = true;
                $t = (new TarunaModel())->byNim($nim);
                $pm = new PasswordResetModel();
                $to = $t ? preg_replace('/\D/', '', (string) $t['whatsapp']) : '';
                if ($t && $t['is_active'] && $to !== '' && $pm->canRequest((int) $t['id'])) {
                    $token = $pm->create((int) $t['id'], $this->input->ip_address());
                    $link = url('reset-password/' . $token);
                    $name = (string) $t['name'];
                    register_shutdown_function(function () use ($to, $name, $link, $nim) {
                        if (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        }
                        try {
                            WaCloud::sendReset($to, $name, $link, $nim);
                        } catch (\Throwable $e) {
                            log_message('error', 'wa_reset: ' . $e->getMessage());
                        }
                    });
                }
            }
        }
        return $this->page('auth/forgot', ['title' => 'Lupa Password', 'error' => $error, 'sent' => $sent, 'nim' => $nim]);
    }

    /** Halaman membuat password baru dari tautan WA. */
    public function reset($token = '')
    {
        $this->throttle(10);
        if (CbAuth::taruna()) {
            return go('taruna');
        }
        $pm = new PasswordResetModel();
        $row = $pm->valid((string) $token);
        $errors = [];
        $t = $row ? (new TarunaModel())->byId((int) $row['taruna_id']) : null;
        if ($row && $t && is_post()) {
            $pass = (string) $this->input->post('password');
            $pass2 = (string) $this->input->post('password2');
            $errors = cb_password_errors($pass, (string) $t['nim']);
            if ($pass !== $pass2) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }
            if (! $errors) {
                (new TarunaModel())->setPassword((int) $t['id'], $pass);
                $pm->consume((int) $t['id']);
                CbAuth::cleared('taruna:' . strtolower((string) $t['nim']));
                flash('success', 'Password berhasil diganti. Silakan login dengan password baru.');
                return go('login');
            }
        }
        return $this->page('auth/reset', ['title' => 'Password Baru', 'valid' => (bool) ($row && $t), 'errors' => $errors, 'nim' => $t['nim'] ?? '', 'name' => $t['name'] ?? '']);
    }

    public function register()
    {
        $this->throttle(10);
        if (CbAuth::taruna()) {
            return go('taruna');
        }
        if (setting('allow_registration', '1') !== '1') {
            return $this->page('auth/register_closed', ['title' => 'Pendaftaran Ditutup']);
        }
        $programs = (new ProgramModel())->active();
        $fieldModel = new FieldModel();
        $fields = $fieldModel->fields();
        $errors = [];

        if (is_post()) {
            if (post('website_url') !== '') {
                show_error('Permintaan ditolak.', 403);
            }
            $taruna = new TarunaModel();
            $nim = strtoupper(post('nim'));
            $name = preg_replace('/\s+/', ' ', post('name'));
            $programId = (int) post('program_id');
            $classGroup = strtoupper(post('class_group'));
            $semester = (int) post('semester');
            $wa = normalize_wa(post('whatsapp'));
            $pass = (string) $this->input->post('password');
            $pass2 = (string) $this->input->post('password2');

            if (! preg_match('/^[A-Z0-9.\-]{4,30}$/', $nim)) {
                $errors[] = 'NIM harus 4–30 karakter (huruf, angka, titik, atau strip).';
            } elseif ($taruna->nimTaken($nim)) {
                $errors[] = 'NIM sudah terdaftar. Silakan login atau hubungi admin.';
            }
            if (str_length($name) < 3 || str_length($name) > 120) {
                $errors[] = 'Nama lengkap wajib diisi (3–120 karakter).';
            }
            if (! (new ProgramModel())->activeExists($programId)) {
                $errors[] = 'Pilih program studi.';
            }
            if (! class_group_valid($classGroup)) {
                $errors[] = 'Pilih kelas (A sampai G).';
            }
            if (! in_array($semester, semester_options(), true)) {
                $errors[] = 'Pilih semester.';
            }
            if ($wa === '') {
                $errors[] = 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
            }
            $errors = array_merge($errors, cb_password_errors($pass, $nim));
            if ($pass !== $pass2) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }
            [$cfValues, $cfErrors] = $fieldModel->collect($fields, (array) $this->input->post());
            $errors = array_merge($errors, $cfErrors);

            if (! $errors) {
                try {
                    $tid = $taruna->register(['nim' => $nim, 'name' => $name, 'program_id' => $programId, 'class_group' => $classGroup, 'semester' => $semester, 'whatsapp' => $wa, 'password' => $pass]);
                    $fieldModel->saveValues($tid, $cfValues);
                    CbAuth::loginTaruna($taruna->byId($tid));
                    flash('success', 'Akun berhasil dibuat. Selamat datang, ' . $name . '!');
                    return go('taruna');
                } catch (\Throwable $ex) {
                    log_message('error', 'register: ' . $ex->getMessage());
                    $errors[] = 'NIM sudah terdaftar atau terjadi kesalahan saat menyimpan.';
                }
            }
        }
        return $this->page('auth/register', ['title' => 'Daftar Taruna', 'errors' => $errors, 'programs' => $programs, 'fields' => $fields]);
    }

    public function exit_impersonation()
    {
        if (CbAuth::impersonating()) {
            CbAuth::logoutTaruna();
            flash('success', 'Kembali ke mode admin.');
            return go('admin/taruna');
        }
        return go('taruna');
    }

    public function logout()
    {
        if (CbAuth::impersonating()) {
            return $this->exit_impersonation();
        }
        CbAuth::logoutTaruna();
        flash('success', 'Anda telah keluar.');
        return go('login');
    }
}
