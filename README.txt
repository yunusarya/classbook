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

DAFTAR DOSEN (v2.5)
- Taruna memilih nama dosen lewat pencarian pada form booking; admin mengelola daftar di menu Dosen.
- Skema v8: tabel lecturers, diisi otomatis dari application/database/dosen.txt (265 nama). Upgrade: hapus writable/install.lock, buka /install sekali.

PERINGKAT PENGGUNAAN (v2.6)
- Dashboard dan Laporan menampilkan peringkat kelas (ruang) terpakai, dosen, dan taruna paling aktif; urutan menurut jumlah booking atau jam pemakaian.
- Laporan: filter Dosen dan tombol Ekspor Peringkat (CSV). Tidak ada perubahan skema basis data.

CETAK LAPORAN & WHATSAPP (v2.7)
- Laporan > Cetak Laporan Manajemen: halaman A4 (kop, ringkasan, peringkat, tanda tangan) untuk dicetak/PDF.
- Ikon WhatsApp admin<->taruna; isi WhatsApp admin di Pengaturan agar tombol ke admin tampil. Tanpa perubahan skema.

KEHADIRAN DOSEN (v2.8)
- Menu Kehadiran Dosen (HRD): tandai Hadir/Tidak hadir per jadwal. Menu Rekap Dosen (Akademik): rekap bulanan, CSV, cetak.
- Skema v9: kolom attendance* pada tabel bookings. Upgrade: hapus writable/install.lock, buka /install sekali.
- Zona waktu bawaan Asia/Jakarta (opsional 'timezone' di local.php).

PROGRAM STUDI & KELAS (v2.9)
- Label "Kelas" (Nautika/MPLM/Teknika) menjadi "Program Studi". Field baru "Kelas" (A-G) pada registrasi, profil, dan data taruna.
- Skema v10: kolom taruna.class_group. Upgrade: hapus writable/install.lock, buka /install sekali.

LAPORAN KEHADIRAN DOSEN OLEH TARUNA (v2.10)
- Taruna wajib melapor: dosen masuk / tidak masuk / diganti hari lain. Booking hari berikutnya ditahan selama ada kelas selesai yang belum dilaporkan.
- Tidak masuk / diganti: booking berstatus Selesai dan ruang dibuka untuk taruna lain.
- Skema v11 (kolom attendance_source, replacement_date; pengaturan attendance_required). Upgrade: hapus writable/install.lock, buka /install sekali.

v2.11 - EDISI DATABASE PORTAL (menyesuaikan salinan server)
- Semua tabel berawalan cb_ dan berada di database portal; tabel tbl_aset_* dibaca dari database yang sama (blok 'asset_db' boleh dikosongkan/dihapus).
- Masuk admin lewat portal (SSO, blok 'portal_sso' pada local.php). Tidak ada perubahan pada local.php Anda.
- Perbaikan: field "Kelas" pada formulir registrasi tidak lagi ganda.
- Upgrade dari v2.4/v2.6 edisi portal: timpa berkas (JANGAN menimpa application/config/local.php), hapus writable/install.lock, buka /install sekali (skema naik ke v11; 265 nama dosen terisi otomatis; data lama tetap).

v2.12 - KELAS GABUNGAN
- Form booking taruna: centang "Kelas gabungan" untuk menampilkan isian Program Studi dan Semester (dropdown); wajib diisi bila dicentang.
- Tampil sebagai label pada Booking Saya, tiket, jadwal (taruna dan admin), daftar booking admin, serta kolom "Kelas Gabungan" pada CSV laporan.
- Skema naik ke v12 (kolom is_combined, combined_program_id, combined_semester, combined_label pada cb_bookings). Upgrade: hapus writable/install.lock, buka /install sekali.

v2.13 - APLIKASI ANDROID (PWA + APK)
- Situs kini dapat dipasang di layar utama Android (PWA): manifest, service worker (hanya berkas statis, halaman HTML tidak disimpan), ikon, dan halaman offline. Perlu HTTPS.
- Berkas: public/manifest.webmanifest, public/sw.js, public/offline.html, public/assets/img/icon-*.png.
- .htaccess mengizinkan /.well-known/assetlinks.json untuk APK jenis TWA (PWABuilder).
- Proyek Android Studio (pembungkus WebView) disediakan terpisah: ClassBook-Android.zip.


v2.14 - Peran akun panel: Admin, Akademik (lihat saja), Rumah Tangga (lihat saja). Login staf di /admin/staf. Skema v13. Lihat CATATAN_UPGRADE_V2.14.txt.

v2.15 - Pencarian pada halaman Jadwal Ruang (admin, akademik, rumah tangga, taruna): ketik nama, NIM, mata kuliah, dosen, ruang, keperluan, kode; hasil dari semua tanggal. Tanpa perubahan skema (tetap v13); cukup timpa file.

v2.16 - Portal Dosen (login /dosen/login, jadwal mengajar, riwayat, profil, WA ketua kelas); admin kelola username/password/HP dosen; ikon WA dosen untuk taruna. Skema v14. Lihat CATATAN_UPGRADE_V2.16.txt.

v2.17 - WhatsApp otomatis ke dosen saat booking (Meta Cloud API), menu Admin > Notifikasi WA (uji kirim, log, kirim ulang). Skema v15. Lihat CATATAN_UPGRADE_V2.17.txt.

v2.18 - Ekspor data dosen ke Excel (.xls) dari Admin > Dosen (mengikuti kata kunci pencarian; tanpa sandi). Tanpa perubahan skema (v15); cukup timpa file.

v2.19 - WA taruna -> dosen (sementara, tanpa API): tombol 'Kirim WA ke dosen' di tiket booking dan ikon WA dosen memakai format baku (Matkul, Prodi, Gedung/kelas, Jam, terima kasih, pesan otomatis ClassBook). Tanpa perubahan skema (v15); cukup timpa file.

v2.20 - Booking manual admin: NIM diganti pemilih Nama Taruna (ketik nama/NIM, pilih dari daftar) dan Nama Dosen dengan pencarian dari daftar dosen. Tanpa perubahan skema (v15); cukup timpa file.

v2.21 - Isian jam di halaman admin (booking manual, jam buka/tutup) memakai pilihan 24 jam (00:00-23:30), tidak lagi AM/PM. Tanpa perubahan skema (v15); cukup timpa file.

v2.22 - Admin dapat membuat booking pada tanggal/jam yang sudah lewat (pencatatan mundur); otomatis berstatus Selesai dan tanpa WA ke dosen. Taruna tetap tidak boleh. Tanpa perubahan skema (v15).
v2.23 - Laporan Dosen (Admin & Akademik): rekap bulanan atau rentang tanggal per dosen, rincian riwayat mengajar, ekspor Excel (.xls), cetak. Kelas gabungan kini memuat pilihan Program Studi, Semester, dan Kelas A-G (skema DB v16).

v2.24 - Kelas gabungan dapat berisi 2 sampai 4 kelas (tiap baris: Program Studi, Semester, Kelas A-G; tombol Tambah/Kurangi). Seluruh kelas gabungan tampil di jadwal, riwayat, Laporan Dosen, dan laporan admin. Skema DB v17 (kolom combined_label diperlebar).

v2.25 - Kehadiran Dosen dan Laporan Dosen: tombol Hadir / Tidak hadir / Diganti / Belum dicek kini menjadi filter (klik lagi 'Semua' untuk menghapus). Isian tanggal berformat hh/bb/tttt dengan tombol kalender. Tanpa perubahan skema (v17); cukup timpa file.

v2.26 - Lapor Kerusakan (taruna): cukup centang masalah (18 pilihan baku, boleh lebih dari satu), tanpa mengetik; tiap centang menjadi satu laporan ke admin. Batas laporan per hari 20. Tanpa perubahan skema (v17); cukup timpa file.

v2.27 - Tema warna baru: dominan merah maroon/burgundy dengan aksen kuning kontras (seluruh halaman, ikon aplikasi/PWA, ekspor Excel, dan cetak). Tanpa perubahan skema (v17); cukup timpa file lalu tekan Ctrl+F5.

v2.28 - Warna maroon dibuat lebih gelap (burgundy tua) dengan aksen kuning tetap. Tanpa perubahan skema (v17); timpa file lalu Ctrl+F5.

v2.29 - Warna maroon utama diset ke kode #5c0a0a (aksen kuning tetap). Tanpa perubahan skema (v17); timpa file lalu Ctrl+F5.

v2.30 - Warna utama mengikuti contoh dari pengguna: #472f34 (cokelat-anggur gelap), aksen kuning tetap. Tanpa perubahan skema (v17); timpa file lalu Ctrl+F5.

v2.31 - Laporan Dosen: kelas gabungan dihitung sebanyak kelas yang digabung (mis. Nautika F + G = dosen dihitung hadir 2x). Rekap (jadwal, hadir, tidak hadir, diganti, belum dicek), riwayat mengajar, ekspor Excel, dan cetak mengikuti aturan ini; riwayat memecah tiap kelas menjadi satu baris. Jam hadir tetap dihitung per pertemuan. Tanpa perubahan skema (v17).

v2.32 - Lupa password taruna: menu "Lupa password?" di halaman login; taruna memasukkan NIM, tautan reset sekali pakai (berlaku 30 menit) dikirim ke WhatsApp terdaftar lewat WhatsApp Cloud API. Perlu template Meta kedua (classbook_reset_password, 2 variabel). Skema DB v18 (tabel cb_password_resets).

v2.33 - Kehadiran Dosen (pengecekan harian, admin): kini per kelas. Kelas gabungan dipecah satu baris per kelas dan dihitung per kelas pada badge/filter (2 kelas = dosen dihitung 2x hadir); status tersimpan per booking sehingga mengikuti kelas pertama. Kolom Kelas ditambahkan. Tanpa perubahan skema (v18).

v2.34 - Booking manual admin: tersedia Kelas gabungan (2-4 kelas; Prodi, Semester, Kelas A-G), juga pada Edit Booking (booking lama dapat dilengkapi kelasnya). Keterangan "input admin" dihapus dari daftar booking: booking yang dibuat admin tampil sama seperti booking taruna. Tanpa perubahan skema (v18).

v2.35.0 (skema v19)
- Admin penuh: tombol "Login sebagai" pada Data Taruna -> masuk langsung ke dashboard mahasiswa (banner "Mode admin" + tombol Kembali ke Admin). Booking tercatat atas nama mahasiswa.
- Mahasiswa tidak dapat booking pada jam yang bersamaan (ruang berbeda pun ditolak), termasuk bila salah satu kelas gabungan sudah punya booking di jam itu.
- Kelas gabungan: tiket/Booking Saya otomatis masuk ke seluruh akun aktif tiap kelas (mis. Nautika F dan G); jadwal menampilkan rincian akun per kelas. Anggota hanya dapat melihat tiket (pembatalan oleh pemesan).
- Tabel baru cb_booking_members. Upgrade: timpa file (kecuali local.php dan writable), hapus writable/install.lock, buka /install sekali.

v2.35.1
- Laporan (admin dan akademik): kolom filter Dosen menampilkan saran nama dosen otomatis saat diketik.

v2.35.2
- Warna aksen (kuning) diganti menjadi #D1FF05 Fluorescent Yellow.

v2.35.3
- Warna utama (sebelumnya maroon) diganti menjadi #D1FF05 Fluorescent Yellow pada sidebar, menu atas, halaman login, tombol, dan tiket. Teks pada area ini memakai warna maroon gelap agar terbaca; tombol aksen/menu aktif memakai maroon.

v2.35.4
- Warna dikembalikan ke maroon #472f34 dengan aksen kuning (seperti v2.34).

v2.35.5 (skema v20)
- Perbaikan error "Terjadi kesalahan saat menyimpan booking" pada kelas gabungan 3-4 kelas (kolom combined_label diperlebar menjadi TEXT). Kegagalan sinkron anggota tidak lagi membatalkan booking.
- Upgrade: timpa file, hapus writable/install.lock, buka /install sekali (atau jalankan classbook-upgrade-v2.35.5.sql di phpMyAdmin).

v2.35.6
- Kelas gabungan: isian kelas dimulai dari 1 baris, dapat ditambah (+ Tambah kelas) atau dikurangi (- Kurangi) secara fleksibel hingga maksimal 4 kelas; berlaku di form taruna dan form booking admin.

v2.36.0 (skema v21)
- Menu Akun Admin: kotak centang hak akses per akun staf (lihat/edit Data Booking, Jadwal Ruang, Laporan Kerusakan, Data Taruna; lihat Laporan Dosen dan Laporan). Peran baru "Staf (hak akses kustom)"; akun Akademik/Rumah Tangga lama memakai hak bawaan sampai hak aksesnya disimpan.
- Kolom baru cb_admins.permissions. Upgrade: timpa file, hapus writable/install.lock, buka /install sekali (atau jalankan classbook-upgrade-v2.36.sql).

v2.37.0 - Fitur "Ganti Ruang"
- Taruna (Booking Saya > Ganti Ruang) dan Admin (Data Booking > Ganti Ruang) dapat memindahkan booking ke ruang lain
  tanpa mengubah tanggal/jam/data lain. Ruang tujuan harus kosong pada jam tersebut, aktif, sama kampus, dan kapasitas cukup.
- Taruna: hanya pemesan, hanya booking yang belum dimulai. Admin/staf: butuh hak "edit data booking".
- Tidak ada perubahan database (tidak perlu SQL).

v2.37.1 - Hak akses "Dashboard Analitik"
- Kotak centang baru "Dashboard Analitik" (lihat) di menu Akun Admin, terpisah dari "Laporan". Admin dapat memberikannya
  ke akun Rumah Tangga, BAAK/Akademik, atau staf lain tanpa membuka halaman Laporan.
- Akun yang sudah memiliki "Laporan" tetap dapat melihat dashboard. Akun Rumah Tangga bawaan (belum diatur manual) otomatis dapat melihat dashboard.
- Tautan di dashboard yang menuju halaman tanpa hak akses disembunyikan. Tidak ada perubahan database.

v2.38.0 - Klik nama peminjam membuka detail peminjam
- Di jadwal ruang (grid dan daftar), dashboard, Data Booking (admin), dan jadwal/dashboard/mengajar dosen, nama peminjam
  kini berupa tautan ke halaman detail: identitas peminjam (NIM, prodi, kelas, semester, WA) dan detail booking.
- Tersedia untuk admin/staf (admin/booking_detail), taruna (taruna/detail), dan dosen (dosen/detail); hanya baca.
- Tidak ada perubahan database.

v2.38.1 - Data Booking lihat-saja untuk BAAK dan Rumah Tangga
- Menu Data Booking dapat dilihat akun dengan hak "Lihat data booking" tanpa tombol Setujui/Tolak/Batalkan/Ganti Ruang/Edit/Hapus dan
  tanpa "+ Buat Booking Manual" (tombol disembunyikan; permintaan ubah data ditolak server). Ikon WhatsApp tetap ada.
- Akun Akademik dan Rumah Tangga bawaan (belum diatur manual) otomatis mendapat "Lihat data booking".
  Akun yang sudah diatur manual: centang "Lihat data booking" di menu Akun Admin. Tidak ada perubahan database.

v2.39.0 - Peminjaman Barang (PUSTIK dan Rumah Tangga) - skema v22
- Taruna: menu "Pinjam Barang" -> pilih PUSTIK atau Rumah Tangga -> pilih barang (stok tersedia ditampilkan) -> ajukan.
  Riwayat dan pinjaman berjalan ada di halaman yang sama; ringkasan pinjaman berjalan tampil di beranda taruna. Maks 3 pinjaman aktif.
- Admin: menu "Barang Pinjaman" (NIM, nama, prodi, kelas, barang, waktu pinjam, No WA + ikon WA, jam kembali, status Dipinjam/Clear).
  Alur status: Menunggu persetujuan -> Dipinjam (disetujui) -> Clear (dikembalikan). Admin dapat menyetujui/menolak/clear/hapus semua.
- Aset pinjaman: admin mengelola daftar PUSTIK dan Rumah Tangga (tambah, tambah banyak, ubah stok, nonaktif/hapus). Daftar PUSTIK
  sudah terisi 20 barang dari gambar yang dikirim (stok awal 1; Proyektor Pi 3).
- Hak akses baru "Pinjaman Barang Rumah Tangga" (lihat/edit) pada Akun Admin: akun staf Rumah Tangga yang dicentang dapat menyetujui,
  clear, dan menambah aset khusus Rumah Tangga saja (tidak melihat PUSTIK).
- WAJIB menjalankan classbook-upgrade-v2.39.sql (atau buka /install untuk upgrade otomatis) pada database portal.

v2.40.0 - Jadwal Ujian / Sidang untuk PPK - skema v23
- Hak akses baru "Jadwal Ujian / Sidang (PPK)" (lihat/edit) di Akun Admin. Buat akun staf (mis. username "ppk") lalu centang
  hak tersebut; akun itu masuk lewat halaman login staf (/admin/staf) dan langsung ke Jadwal Ujian. Admin utama otomatis punya semua hak.
- Input: Nama, NIM, No WA (opsional; otomatis dari data taruna bila NIM terdaftar), Prodi (tombol), Judul, Ruang Ujian 1/2/3,
  Tanggal (hh/bb/tttt), Jam mulai/selesai per 15 menit (tanpa batas durasi), Dosen Penguji 1, 2 (wajib) dan 3 (opsional) lewat pencarian.
- Sistem menolak ruang atau dosen penguji yang bentrok pada jam beririsan. Jadwal dapat diedit penuh (termasuk status Selesai/Dibatalkan) dan dihapus.
- Ikon WA ke mahasiswa dan tiap penguji dengan pesan pemberitahuan sidang (nama, NIM, prodi, judul, ruang, tanggal, jam, para penguji).
- Dashboard Ujian: total, hari ini, 7 hari ke depan, jam ruang, grafik per bulan/ruang/prodi/dosen penguji/jam mulai, dan ujian terdekat.
- WAJIB menjalankan classbook-upgrade-v2.40.sql (setelah v2.39 bila belum) atau buka /install untuk upgrade otomatis.

v2.40.1 - Dosen Penguji 1, 2, dan 3 kini wajib diisi pada jadwal ujian. Tidak ada perubahan database.

v2.41.0 - Ruang Ujian di Jadwal Ruang + Lapor Kerusakan Ruang Ujian - skema v24
- Ruang Ujian 1, 2, 3 tampil sebagai baris tambahan pada grid Jadwal Ruang (admin, taruna, dosen) dengan blok "Ujian: nama mahasiswa".
  Admin/PPK dapat mengklik blok untuk membuka jadwal ujian.
- PPK (hak "Jadwal Ujian / Sidang") dapat melapor kerusakan Ruang Ujian 1/2/3 lewat tombol "Lapor Kerusakan" / "Lapor Kerusakan Ruang"
  (ceklist yang sama dengan laporan taruna + keterangan lain). Laporan masuk ke menu Laporan Kerusakan (Rumah Tangga/Admin) dan
  status serta tanggapan Rumah Tangga terlihat di halaman PPK.
- WAJIB menjalankan classbook-upgrade-v2.41.sql (satu kali) atau buka /install untuk upgrade otomatis.

v2.42.0 - Dashboard Laporan Kerusakan & Dashboard Peminjaman Barang
- Dashboard Kerusakan: grafik item kerusakan tertinggi (berdasarkan centang laporan), ruang, tren bulanan, status, sumber.
- Dashboard Peminjaman: barang paling sering dipinjam, pemilik, tren, prodi, peminjam teraktif, keterlambatan.
- Hak akses baru (Akun Admin): "Dashboard Laporan Kerusakan" dan "Dashboard Peminjaman Barang". Admin utama mencentang per akun.
- Staf Rumah Tangga hanya melihat data peminjaman Rumah Tangga. Tanpa perubahan database.

v2.43.0 - Undangan Rapat (Sekretariat) - skema v25
- Menu "Undangan Rapat": perihal, tempat, tanggal (hari otomatis), jam, dosen diundang (tombol + Tambah Dosen).
- Dosen yang sedang mengajar / menguji / sudah diundang rapat lain pada jam itu tidak dapat dipilih (abu-abu) dan ditolak saat simpan.
- Halaman detail memuat tombol WA per dosen (pesan undangan siap kirim).
- Hak akses baru "Undangan Rapat (Sekretariat)" (lihat/ubah) di Akun Admin. Jalankan classbook-upgrade-v2.43.sql.
