-- AMNI ClassBook v2.35.5 - SQL manual (opsional; sama dengan yang dijalankan /install otomatis)
-- Jalankan di phpMyAdmin pada database pore2337_portal. Aman dijalankan berulang.

-- 1) Tabel anggota kelas gabungan (tiket masuk ke semua akun kelas yang digabung)
CREATE TABLE IF NOT EXISTS cb_booking_members (
  booking_id INT UNSIGNED NOT NULL,
  taruna_id INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'anggota',
  class_label VARCHAR(160) NULL,
  PRIMARY KEY (booking_id, taruna_id),
  KEY idx_bm_taruna (taruna_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Perlebar kolom label kelas gabungan (penyebab error saat 3-4 kelas dengan nama prodi panjang)
ALTER TABLE cb_bookings MODIFY combined_label TEXT NULL;

-- 3) Tandai versi skema
UPDATE cb_settings SET svalue = '20' WHERE skey = 'schema_version';
