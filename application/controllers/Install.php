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
            $this->upgrade();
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
                    (new LecturerModel())->seedIfEmpty();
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

    /** Naikkan skema basis data lama (v1.x) ke versi 4 tanpa menghapus data. */
    private function upgrade(): void
    {
        $db = $this->db;
        $ver = (int) SettingModel::value('schema_version', '1');
        if ($ver >= 25) {
            return;
        }
        $add = static function (string $table, string $col, string $ddl) use ($db): void {
            if (! $db->query("SHOW COLUMNS FROM `$table` LIKE ?", [$col])->row_array()) {
                $db->simple_query("ALTER TABLE `$table` ADD COLUMN $ddl");
            }
        };
        $sm = new SettingModel();
        if ($ver < 2) {
            $add('cb_bookings', 'lecturer_name', 'lecturer_name VARCHAR(120) NULL AFTER purpose');
            $add('cb_bookings', 'course_name', 'course_name VARCHAR(150) NULL AFTER lecturer_name');
            $sm->put('slot_minutes', '30');
        }
        $add('cb_bookings', 'campus', 'campus VARCHAR(40) NULL AFTER course_name');
        $db->query("INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('campus_options', ?)", ["Kampus 1\nKampus 2"]);
        $add('cb_rooms', 'campus', 'campus VARCHAR(40) NULL AFTER facilities');
        $db->query("INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('taruna_wa_visible', '1')");
        if ($ver < 5) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_buildings (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(100) NOT NULL, campus VARCHAR(40) NULL, PRIMARY KEY (id), UNIQUE KEY uq_building_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $add('cb_rooms', 'code', 'code VARCHAR(30) NULL');
            $add('cb_rooms', 'building_id', 'building_id INT UNSIGNED NULL');
            $add('cb_rooms', 'asset_ref', 'asset_ref INT NULL');
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_asset_catalog (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(100) NOT NULL, type VARCHAR(30) NOT NULL DEFAULT '', PRIMARY KEY (id), UNIQUE KEY uq_asset_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_room_assets (id INT UNSIGNED NOT NULL AUTO_INCREMENT, room_id INT UNSIGNED NOT NULL, catalog_id INT UNSIGNED NOT NULL, brand VARCHAR(60) NULL, qty INT NOT NULL DEFAULT 1, condition_status VARCHAR(20) NOT NULL DEFAULT 'Terpakai', note VARCHAR(160) NULL, year_bought INT NULL, PRIMARY KEY (id), KEY idx_ra_room (room_id), CONSTRAINT fk_ra_room FOREIGN KEY (room_id) REFERENCES cb_rooms (id) ON DELETE CASCADE, CONSTRAINT fk_ra_cat FOREIGN KEY (catalog_id) REFERENCES cb_asset_catalog (id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 6) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_damage_reports ( id INT UNSIGNED NOT NULL AUTO_INCREMENT, room_id INT UNSIGNED NOT NULL, booking_id INT UNSIGNED NULL, taruna_id INT UNSIGNED NULL, reporter_name VARCHAR(100) NOT NULL, reporter_nim VARCHAR(30) NOT NULL, asset_id INT UNSIGNED NULL, item_label VARCHAR(100) NOT NULL, note VARCHAR(500) NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'baru', admin_note VARCHAR(300) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL, PRIMARY KEY (id), KEY idx_dr_room (room_id), KEY idx_dr_status (status), KEY idx_dr_taruna (taruna_id), CONSTRAINT fk_dr_room FOREIGN KEY (room_id) REFERENCES cb_rooms (id) ON DELETE CASCADE, CONSTRAINT fk_dr_booking FOREIGN KEY (booking_id) REFERENCES cb_bookings (id) ON DELETE SET NULL, CONSTRAINT fk_dr_taruna FOREIGN KEY (taruna_id) REFERENCES cb_taruna (id) ON DELETE SET NULL ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        if ($ver < 7) {
            $hadCol = (bool) $db->query("SHOW COLUMNS FROM `cb_room_assets` LIKE 'source_id'")->row_array();
            $add('cb_buildings', 'source_id', 'source_id INT NULL, ADD KEY idx_bld_source (source_id)');
            $add('cb_asset_catalog', 'source_id', 'source_id INT NULL, ADD KEY idx_cat_source (source_id)');
            $add('cb_room_assets', 'source_id', 'source_id INT NULL, ADD KEY idx_ra_source (source_id)');
            if (! $hadCol) {
                // Baris hasil impor lama (ruang bertaut aset) ditandai 0 agar "diadopsi" oleh sinkronisasi pertama.
                $db->simple_query('UPDATE cb_room_assets SET source_id = 0 WHERE source_id IS NULL AND room_id IN (SELECT id FROM cb_rooms WHERE asset_ref IS NOT NULL)');
            }
        }
        if ($ver < 8) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_lecturers (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (id), UNIQUE KEY uq_lecturer_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 9) {
            $add('cb_bookings', 'attendance', 'attendance VARCHAR(12) NULL');
            $add('cb_bookings', 'attendance_note', 'attendance_note VARCHAR(160) NULL');
            $add('cb_bookings', 'attendance_by', 'attendance_by INT NULL');
            $add('cb_bookings', 'attendance_at', 'attendance_at DATETIME NULL');
            $hasIdx = (bool) $db->query("SHOW INDEX FROM cb_bookings WHERE Key_name = 'idx_booking_lecturer'")->row_array();
            if (! $hasIdx) {
                $db->simple_query('ALTER TABLE cb_bookings ADD KEY idx_booking_lecturer (lecturer_name, booking_date)');
            }
        }
        if ($ver < 10) {
            $add('cb_taruna', 'class_group', 'class_group CHAR(1) NULL AFTER program_id');
        }
        if ($ver < 11) {
            $add('cb_bookings', 'attendance_source', 'attendance_source VARCHAR(10) NULL');
            $add('cb_bookings', 'replacement_date', 'replacement_date DATE NULL');
            $db->query("INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('attendance_required', '1')");
            // Kewajiban lapor hanya berlaku untuk booking mulai hari pemutakhiran (data lama tidak menjadi tunggakan).
            $db->query("INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('attendance_required_from', ?)", [date('Y-m-d')]);
        }
        if ($ver < 12) {
            $add('cb_bookings', 'is_combined', 'is_combined TINYINT(1) NOT NULL DEFAULT 0');
            $add('cb_bookings', 'combined_program_id', 'combined_program_id INT UNSIGNED NULL');
            $add('cb_bookings', 'combined_semester', 'combined_semester TINYINT UNSIGNED NULL');
            $add('cb_bookings', 'combined_label', 'combined_label VARCHAR(100) NULL');
        }
        if ($ver < 13) {
            $add('cb_admins', 'role', "role VARCHAR(20) NOT NULL DEFAULT 'admin'");
        }
        if ($ver < 14) {
            $add('cb_lecturers', 'username', 'username VARCHAR(40) NULL, ADD UNIQUE KEY uq_lecturer_username (username)');
            $add('cb_lecturers', 'password_hash', 'password_hash VARCHAR(255) NULL');
            $add('cb_lecturers', 'whatsapp', 'whatsapp VARCHAR(20) NULL');
            $add('cb_lecturers', 'last_login', 'last_login DATETIME NULL');
        }
        if ($ver < 15) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_wa_log (id INT UNSIGNED NOT NULL AUTO_INCREMENT, created_at DATETIME NOT NULL, booking_id INT UNSIGNED NULL, lecturer_name VARCHAR(120) NULL, to_number VARCHAR(20) NULL, status VARCHAR(10) NOT NULL, http_code INT NULL, message_id VARCHAR(120) NULL, detail VARCHAR(500) NULL, PRIMARY KEY (id), KEY idx_walog_booking (booking_id), KEY idx_walog_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 16) {
            $add('cb_bookings', 'combined_class', 'combined_class VARCHAR(2) NULL');
        }
        if ($ver < 17) {
            $db->simple_query('ALTER TABLE cb_bookings MODIFY combined_label VARCHAR(255) NULL');
        }
        if ($ver < 18) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_password_resets (id INT UNSIGNED NOT NULL AUTO_INCREMENT, taruna_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME NULL, ip VARCHAR(45) NULL, PRIMARY KEY (id), KEY idx_pr_token (token_hash), KEY idx_pr_taruna (taruna_id, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 19) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_booking_members (booking_id INT UNSIGNED NOT NULL, taruna_id INT UNSIGNED NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'anggota', class_label VARCHAR(160) NULL, PRIMARY KEY (booking_id, taruna_id), KEY idx_bm_taruna (taruna_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 20) {
            $db->simple_query('ALTER TABLE cb_bookings MODIFY combined_label TEXT NULL');
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_booking_members (booking_id INT UNSIGNED NOT NULL, taruna_id INT UNSIGNED NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'anggota', class_label VARCHAR(160) NULL, PRIMARY KEY (booking_id, taruna_id), KEY idx_bm_taruna (taruna_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 21) {
            $has = $db->query("SHOW COLUMNS FROM cb_admins LIKE 'permissions'")->num_rows();
            if (! $has) {
                $db->simple_query('ALTER TABLE cb_admins ADD COLUMN permissions TEXT NULL');
            }
        }
        if ($ver < 22) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_loan_items (id INT UNSIGNED NOT NULL AUTO_INCREMENT, owner VARCHAR(20) NOT NULL, name VARCHAR(160) NOT NULL, stock INT NOT NULL DEFAULT 1, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_li_owner (owner, is_active)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_loans (id INT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(20) NOT NULL, taruna_id INT UNSIGNED NOT NULL, owner VARCHAR(20) NOT NULL, item_id INT UNSIGNED NOT NULL, item_name VARCHAR(160) NOT NULL, qty INT NOT NULL DEFAULT 1, note VARCHAR(200) NULL, status VARCHAR(12) NOT NULL DEFAULT 'pending', requested_at DATETIME NOT NULL, approved_at DATETIME NULL, approved_by VARCHAR(60) NULL, returned_at DATETIME NULL, admin_note VARCHAR(200) NULL, PRIMARY KEY (id), UNIQUE KEY uq_loan_code (code), KEY idx_loan_taruna (taruna_id, status), KEY idx_loan_item (item_id, status), KEY idx_loan_owner (owner, status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if ((int) $db->query("SELECT COUNT(*) AS n FROM cb_loan_items")->row()->n === 0) {
                (new LoanModel())->seedPustik();
            }
        }
        if ($ver < 23) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_exams (id INT UNSIGNED NOT NULL AUTO_INCREMENT, student_name VARCHAR(120) NOT NULL, nim VARCHAR(30) NOT NULL, student_wa VARCHAR(30) NULL, program_id INT UNSIGNED NULL, program_name VARCHAR(100) NULL, title VARCHAR(400) NOT NULL, room TINYINT UNSIGNED NOT NULL, exam_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, ex1_id INT UNSIGNED NULL, ex1_name VARCHAR(120) NULL, ex2_id INT UNSIGNED NULL, ex2_name VARCHAR(120) NULL, ex3_id INT UNSIGNED NULL, ex3_name VARCHAR(120) NULL, status VARCHAR(12) NOT NULL DEFAULT 'terjadwal', created_by VARCHAR(60) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_ex_date (exam_date, room), KEY idx_ex_nim (nim)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($ver < 24) {
            $db->simple_query('ALTER TABLE cb_damage_reports MODIFY room_id INT UNSIGNED NULL');
            $add('cb_damage_reports', 'exam_room', 'exam_room TINYINT UNSIGNED NULL AFTER room_id');
            $add('cb_damage_reports', 'exam_id', 'exam_id INT UNSIGNED NULL AFTER exam_room');
        }
        if ($ver < 25) {
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_meetings (id INT UNSIGNED NOT NULL AUTO_INCREMENT, subject VARCHAR(300) NOT NULL, place VARCHAR(200) NOT NULL, meet_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, note VARCHAR(300) NULL, status VARCHAR(12) NOT NULL DEFAULT 'terjadwal', created_by VARCHAR(60) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_meet_date (meet_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $db->simple_query("CREATE TABLE IF NOT EXISTS cb_meeting_invitees (id INT UNSIGNED NOT NULL AUTO_INCREMENT, meeting_id INT UNSIGNED NOT NULL, lecturer_id INT UNSIGNED NOT NULL, lecturer_name VARCHAR(120) NOT NULL, PRIMARY KEY (id), KEY idx_mi_meeting (meeting_id), KEY idx_mi_lecturer (lecturer_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        $sm->put('schema_version', '25');
        (new LecturerModel())->seedIfEmpty();
    }

    private function lock(): void
    {
        @file_put_contents(WRITEPATH . 'install.lock', 'installed ' . date('c'));
    }
}
