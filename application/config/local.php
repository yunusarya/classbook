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
		'database' => 'pore2337_portal',
		'username' => 'pore2337',
		'password' => '7v%D8bbRP9ssED*Q',
		'port'     => 3306,
	),

	// Basis data MySQL/MariaDB (buat di cPanel > MySQL Database Wizard)
	'db' => array(
		'hostname' => 'localhost',
		'database' => 'pore2337_portal',
		'username' => 'pore2337',
		'password' => '7v%D8bbRP9ssED*Q',
		'port'     => 3306,
	),
	
	//tiket dari portal>classbook
	'portal_sso' => array(
    'secret'     => 'asjhdgajhsdgajkxcbmkasjdkajsckajwdkjahskcjhxjkchyrgyegyq',
    'login_url'  => 'https://portal.unimar-amni.ac.id/v1/administrasi',
    'logout_url' => 'https://portal.unimar-amni.ac.id/v1/classbookadmin/keluar',
    'levels'     => array(69, 91),
	),
);
