AMNI ClassBook v2.1 (CodeIgniter 3.1.13, MVC)
1. Syarat: PHP 7.4 atau lebih baru (disarankan 8.1; juga berjalan di 8.2/8.3), ekstensi mysqli & mbstring, MySQL/MariaDB, HTTPS aktif.
2. Arahkan document root domain ke folder "public".
3. Salin application/config/local.php.example menjadi local.php, isi base_url dan database.
4. Pastikan folder writable/ (cache, logs, session) dapat ditulisi (chmod 755/775).
5. Buka https://DOMAIN/install, buat admin. Installer terkunci otomatis (writable/install.lock).
6. Upgrade dari v1.x/v2.0: pakai database yang sama; installer memigrasi ke skema v4.

SINKRON ASET (v2.4)
- Menu Admin > Sinkron Aset menyalin gedung, ruang, dan barang dari database program aset lama (hanya dibaca).
- Isi blok 'asset_db' di application/config/local.php (contoh di local.php.example); beri user database hak SELECT pada database aset lewat cPanel > MySQL Databases.
- Upgrade dari v2.3 atau lebih lama: hapus writable/install.lock, buka /install sekali (skema naik ke v7).
- import_aset.sql tidak lagi disertakan; sinkronisasi pertama memuat seluruh data. Lihat panduan Bagian 9.
