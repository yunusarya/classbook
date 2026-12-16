-- AMNI ClassBook v2.36.0 - SQL manual (opsional; sama dengan yang dijalankan /install otomatis)
-- Jalankan di phpMyAdmin pada database pore2337_portal. Cukup 1 kali; abaikan error "Duplicate column" bila sudah ada.

-- Hak akses per akun staf (kotak centang lihat/edit)
ALTER TABLE cb_admins ADD COLUMN permissions TEXT NULL;

UPDATE cb_settings SET svalue = '21' WHERE skey = 'schema_version';
