<?php
/*
 * AMNI ClassBook (CodeIgniter 3) - berkas konfigurasi.
 * SALIN berkas ini menjadi "local.php" (di folder yang sama), lalu isi nilainya.
 * Jangan pernah membagikan local.php. Folder application/ tidak dapat diakses lewat web
 * bila document root diarahkan ke folder "public".
 */
return array(
	// 'production' = error tidak ditampilkan ke pengunjung. Gunakan 'development' hanya saat uji coba.
	'environment' => 'production',

	// Alamat situs, wajib diakhiri garis miring
	'base_url' => 'https://classbook.portal.unimar-amni.ac.id/',

	// true bila situs sudah memakai HTTPS (cookie hanya dikirim lewat HTTPS)
	'force_https' => true,

	// Isi dengan teks acak panjang (minimal 32 karakter)
	'encryption_key' => 'GANTI-DENGAN-TEKS-ACAK-PANJANG-MINIMAL-32-KARAKTER',

	// OPSIONAL - database program aset lama (hanya dibaca, tidak pernah diubah) untuk menu "Sinkron Aset".
	// Pada cPanel yang sama, tambahkan user ke database aset lewat MySQL Databases > Add User To Database
	// dengan hak SELECT saja, lalu isi di bawah ini. Hapus blok ini bila tidak dipakai.
	'asset_db' => array(
		'hostname' => 'localhost',
		'database' => 'NAMA_DATABASE_ASET',
		'username' => 'USER_DATABASE_ASET',
		'password' => 'PASSWORD_DATABASE_ASET',
		'port'     => 3306,
	),

	// Basis data MySQL/MariaDB (buat di cPanel > MySQL Database Wizard)
	'db' => array(
		'hostname' => 'localhost',
		'database' => 'NAMA_DATABASE',
		'username' => 'USER_DATABASE',
		'password' => 'PASSWORD_DATABASE',
		'port'     => 3306,
	),
);
