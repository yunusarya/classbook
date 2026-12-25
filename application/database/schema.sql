SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cb_admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',
  permissions TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_programs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_program_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_lecturers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  username VARCHAR(40) NULL,
  password_hash VARCHAR(255) NULL,
  whatsapp VARCHAR(20) NULL,
  last_login DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lecturer_name (name),
  UNIQUE KEY uq_lecturer_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_buildings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  campus VARCHAR(40) NULL,
  source_id INT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_building_name (name),
  KEY idx_bld_source (source_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_rooms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  floor INT NULL,
  capacity INT NOT NULL DEFAULT 0,
  facilities VARCHAR(255) NULL,
  campus VARCHAR(40) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  code VARCHAR(30) NULL,
  building_id INT UNSIGNED NULL,
  asset_ref INT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_room_name (name),
  KEY idx_room_building (building_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_asset_catalog (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  type VARCHAR(30) NOT NULL DEFAULT '',
  source_id INT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asset_name (name),
  KEY idx_cat_source (source_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_room_assets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NOT NULL,
  catalog_id INT UNSIGNED NOT NULL,
  brand VARCHAR(60) NULL,
  qty INT NOT NULL DEFAULT 1,
  condition_status VARCHAR(20) NOT NULL DEFAULT 'Terpakai',
  note VARCHAR(160) NULL,
  year_bought INT NULL,
  source_id INT NULL,
  PRIMARY KEY (id),
  KEY idx_ra_room (room_id),
  KEY idx_ra_source (source_id),
  CONSTRAINT fk_ra_room FOREIGN KEY (room_id) REFERENCES cb_rooms (id) ON DELETE CASCADE,
  CONSTRAINT fk_ra_cat FOREIGN KEY (catalog_id) REFERENCES cb_asset_catalog (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_taruna (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim VARCHAR(30) NOT NULL,
  name VARCHAR(120) NOT NULL,
  program_id INT UNSIGNED NULL,
  class_group CHAR(1) NULL,
  semester TINYINT UNSIGNED NOT NULL DEFAULT 1,
  whatsapp VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_taruna_nim (nim),
  KEY idx_taruna_program (program_id),
  CONSTRAINT fk_taruna_program FOREIGN KEY (program_id) REFERENCES cb_programs (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_custom_fields (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  label VARCHAR(100) NOT NULL,
  field_key VARCHAR(60) NOT NULL,
  field_type VARCHAR(20) NOT NULL DEFAULT 'text',
  options TEXT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_field_key (field_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_taruna_field_values (
  taruna_id INT UNSIGNED NOT NULL,
  field_id INT UNSIGNED NOT NULL,
  value TEXT NULL,
  PRIMARY KEY (taruna_id, field_id),
  CONSTRAINT fk_tfv_taruna FOREIGN KEY (taruna_id) REFERENCES cb_taruna (id) ON DELETE CASCADE,
  CONSTRAINT fk_tfv_field FOREIGN KEY (field_id) REFERENCES cb_custom_fields (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(12) NOT NULL,
  taruna_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  booking_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  purpose VARCHAR(255) NOT NULL,
  lecturer_name VARCHAR(120) NULL,
  course_name VARCHAR(150) NULL,
  campus VARCHAR(40) NULL,
  participants INT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'approved',
  admin_note VARCHAR(255) NULL,
  attendance VARCHAR(12) NULL,
  attendance_note VARCHAR(160) NULL,
  attendance_by INT NULL,
  attendance_at DATETIME NULL,
  attendance_source VARCHAR(10) NULL,
  replacement_date DATE NULL,
  is_combined TINYINT(1) NOT NULL DEFAULT 0,
  combined_program_id INT UNSIGNED NULL,
  combined_semester TINYINT UNSIGNED NULL,
  combined_label TEXT NULL,
  combined_class VARCHAR(2) NULL,
  created_by_admin TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_code (code),
  KEY idx_booking_lookup (room_id, booking_date, status),
  KEY idx_booking_date (booking_date),
  KEY idx_booking_taruna (taruna_id),
  KEY idx_booking_lecturer (lecturer_name, booking_date),
  CONSTRAINT fk_booking_taruna FOREIGN KEY (taruna_id) REFERENCES cb_taruna (id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_room FOREIGN KEY (room_id) REFERENCES cb_rooms (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_damage_reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_id INT UNSIGNED NULL,
  exam_room TINYINT UNSIGNED NULL,
  exam_id INT UNSIGNED NULL,
  booking_id INT UNSIGNED NULL,
  taruna_id INT UNSIGNED NULL,
  reporter_name VARCHAR(100) NOT NULL,
  reporter_nim VARCHAR(30) NOT NULL,
  asset_id INT UNSIGNED NULL,
  item_label VARCHAR(100) NOT NULL,
  note VARCHAR(500) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'baru',
  admin_note VARCHAR(300) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_dr_room (room_id),
  KEY idx_dr_status (status),
  KEY idx_dr_taruna (taruna_id),
  CONSTRAINT fk_dr_room FOREIGN KEY (room_id) REFERENCES cb_rooms (id) ON DELETE CASCADE,
  CONSTRAINT fk_dr_booking FOREIGN KEY (booking_id) REFERENCES cb_bookings (id) ON DELETE SET NULL,
  CONSTRAINT fk_dr_taruna FOREIGN KEY (taruna_id) REFERENCES cb_taruna (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_settings (
  skey VARCHAR(60) NOT NULL,
  svalue TEXT NULL,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ident VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempt_ident (ident, created_at),
  KEY idx_attempt_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_wa_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  created_at DATETIME NOT NULL,
  booking_id INT UNSIGNED NULL,
  lecturer_name VARCHAR(120) NULL,
  to_number VARCHAR(20) NULL,
  status VARCHAR(10) NOT NULL,
  http_code INT NULL,
  message_id VARCHAR(120) NULL,
  detail VARCHAR(500) NULL,
  PRIMARY KEY (id),
  KEY idx_walog_booking (booking_id),
  KEY idx_walog_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO cb_programs (name, is_active, sort_order) VALUES ('Nautika', 1, 1);
INSERT IGNORE INTO cb_programs (name, is_active, sort_order) VALUES ('MPLM', 1, 2);
INSERT IGNORE INTO cb_programs (name, is_active, sort_order) VALUES ('Teknika', 1, 3);

INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 101', 1, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 102', 1, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 201', 2, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 202', 2, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 301', 3, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 302', 3, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 401', 4, 0, NULL, 1, NOW());
INSERT IGNORE INTO cb_rooms (name, floor, capacity, facilities, is_active, created_at) VALUES ('Sabang 402', 4, 0, NULL, 1, NOW());

CREATE TABLE IF NOT EXISTS cb_password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  taruna_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  PRIMARY KEY (id),
  KEY idx_pr_token (token_hash),
  KEY idx_pr_taruna (taruna_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_booking_members (
  booking_id INT UNSIGNED NOT NULL,
  taruna_id INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'anggota',
  class_label VARCHAR(160) NULL,
  PRIMARY KEY (booking_id, taruna_id),
  KEY idx_bm_taruna (taruna_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_loan_items (id INT UNSIGNED NOT NULL AUTO_INCREMENT, owner VARCHAR(20) NOT NULL, name VARCHAR(160) NOT NULL, stock INT NOT NULL DEFAULT 1, is_active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_li_owner (owner, is_active)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_loans (id INT UNSIGNED NOT NULL AUTO_INCREMENT, code VARCHAR(20) NOT NULL, taruna_id INT UNSIGNED NOT NULL, owner VARCHAR(20) NOT NULL, item_id INT UNSIGNED NOT NULL, item_name VARCHAR(160) NOT NULL, qty INT NOT NULL DEFAULT 1, note VARCHAR(200) NULL, status VARCHAR(12) NOT NULL DEFAULT 'pending', requested_at DATETIME NOT NULL, approved_at DATETIME NULL, approved_by VARCHAR(60) NULL, returned_at DATETIME NULL, admin_note VARCHAR(200) NULL, PRIMARY KEY (id), UNIQUE KEY uq_loan_code (code), KEY idx_loan_taruna (taruna_id, status), KEY idx_loan_item (item_id, status), KEY idx_loan_owner (owner, status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cb_exams (id INT UNSIGNED NOT NULL AUTO_INCREMENT, student_name VARCHAR(120) NOT NULL, nim VARCHAR(30) NOT NULL, student_wa VARCHAR(30) NULL, program_id INT UNSIGNED NULL, program_name VARCHAR(100) NULL, title VARCHAR(400) NOT NULL, room TINYINT UNSIGNED NOT NULL, exam_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, ex1_id INT UNSIGNED NULL, ex1_name VARCHAR(120) NULL, ex2_id INT UNSIGNED NULL, ex2_name VARCHAR(120) NULL, ex3_id INT UNSIGNED NULL, ex3_name VARCHAR(120) NULL, status VARCHAR(12) NOT NULL DEFAULT 'terjadwal', created_by VARCHAR(60) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_ex_date (exam_date, room), KEY idx_ex_nim (nim)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cb_loan_items (owner, name, stock, is_active, created_at)
SELECT s.owner, s.name, s.stock, s.is_active, s.created_at FROM (
SELECT 'pustik' AS owner, 'Satu Set Inventaris MPLM 1 (Webcam, Tripod, Sound, Konverter HDMI)' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Konverter HDMI 1' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Konverter HDMI 2' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Konverter HDMI 3' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Konverter HDMI 4' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Webcam 1' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Webcam 2' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Kabel VGA Pendek' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Kabel VGA Panjang' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Kabel HDMI Pendek' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Kabel HDMI Panjang' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Proyektor Pi (Kabel VGA, Kabel Power, Roll Listrik, Tas)' AS name, 3 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Laptop Inventaris 1 (Blue)' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Laptop Inventaris 2 (Gold 1)' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Laptop Inventaris 3 (Gold 2)' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Speaker Logitech' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Tripod 1' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Tripod 2' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Roll Listrik' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
UNION ALL SELECT 'pustik' AS owner, 'Satu Set Inventaris MPLM 2 (Webcam, Tripod, Sound, Konverter HDMI)' AS name, 1 AS stock, 1 AS is_active, NOW() AS created_at
) s WHERE NOT EXISTS (SELECT 1 FROM cb_loan_items);

INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('app_name', 'AMNI ClassBook');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('institution', 'Universitas Maritim AMNI');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('open_time', '07:00');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('close_time', '21:00');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('slot_minutes', '30');
CREATE TABLE IF NOT EXISTS cb_meetings (id INT UNSIGNED NOT NULL AUTO_INCREMENT, subject VARCHAR(300) NOT NULL, place VARCHAR(200) NOT NULL, meet_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, note VARCHAR(300) NULL, status VARCHAR(12) NOT NULL DEFAULT 'terjadwal', created_by VARCHAR(60) NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_meet_date (meet_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS cb_meeting_invitees (id INT UNSIGNED NOT NULL AUTO_INCREMENT, meeting_id INT UNSIGNED NOT NULL, lecturer_id INT UNSIGNED NOT NULL, lecturer_name VARCHAR(120) NOT NULL, PRIMARY KEY (id), KEY idx_mi_meeting (meeting_id), KEY idx_mi_lecturer (lecturer_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('schema_version', '25');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('taruna_wa_visible', '1');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('campus_options', 'Kampus 1
Kampus 2');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('open_days', '1,2,3,4,5,6,7');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('max_duration_hours', '4');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('max_advance_days', '30');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('max_active_bookings', '3');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('auto_approve', '1');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('allow_registration', '1');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('admin_wa', '');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('attendance_required', '1');
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('attendance_required_from', DATE_FORMAT(CURDATE(), '%Y-%m-%d'));
INSERT IGNORE INTO cb_settings (skey, svalue) VALUES ('announcement', '');
