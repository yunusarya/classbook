<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $labels = ['gedung_baru' => 'Gedung baru', 'barang_baru' => 'Jenis barang baru', 'barang_diubah' => 'Jenis barang diperbarui', 'ruang_baru' => 'Ruang baru (nonaktif)',
  'ruang_tertaut' => 'Ruang ditautkan', 'ruang_diubah' => 'Ruang diperbarui (kode/gedung)', 'isi_baru' => 'Barang ditambahkan', 'isi_diubah' => 'Barang diperbarui',
  'isi_dihapus' => 'Barang dihapus (sudah tidak ada di portal)', 'isi_diadopsi' => 'Barang hasil impor lama ditautkan', 'isi_dilewati' => 'Baris portal dilewati (ruang/barang tidak ada)',
  'isi_manual_dipertahankan' => 'Barang lama tak ada di portal (dipertahankan)', 'ruang_hilang_di_portal' => 'Ruang sudah tidak ada di portal (dipertahankan)']; ?>
<div class="card"><h2>Sinkron Aset dari Program Aset Lama</h2>
  <p>Menyalin data gedung, ruang, dan barang dari modul Aset portal (tabel <code>tbl_aset_*</code>) ke ClassBook. Sinkronisasi bersifat satu arah (portal → ClassBook); tabel aset portal hanya dibaca dan tidak pernah diubah.</p>
  <ul class="plain">
    <li>Barang yang berasal dari portal mengikuti portal. Perubahan manual pada barang tersebut akan tertimpa pada sinkronisasi berikutnya.</li>
    <li>Barang yang ditambahkan manual di ClassBook tidak disentuh.</li>
    <li>Nama ruang, status aktif, kampus, dan kapasitas yang sudah Anda atur tidak ditimpa.</li>
    <li>Barang berstatus Rusak karena laporan taruna yang belum Selesai tidak ditimpa sampai laporannya Selesai.</li>
  </ul>
  <?php if ($status === 'none'): ?><div class="alert alert-error">Koneksi database belum tersedia.</div>
  <?php elseif ($status === 'fail'): ?><div class="alert alert-error">Tidak dapat membaca tabel aset portal (<code>tbl_aset_gedung</code>, <code>tbl_aset_ruang</code>, <code>tbl_aset_barang</code>, <code>tbl_aset_inventaris</code>). Pastikan modul Aset portal ada di database ini.</div>
  <?php else: ?><div class="alert alert-success">Tabel aset portal terbaca: <?= (int) $counts['gedung'] ?> gedung, <?= (int) $counts['ruang'] ?> ruang, <?= (int) $counts['barang'] ?> jenis barang, <?= (int) $counts['inventaris'] ?> baris inventaris.</div>
  <form method="post" data-confirm="Jalankan sinkronisasi aset sekarang?"><?= csrf_field() ?><button class="btn btn-gold" type="submit">Sinkron Sekarang</button></form>
  <?php endif; ?>
</div>
<div class="card"><h2>Sinkronisasi terakhir</h2>
  <?php if ($last): ?><p>Waktu: <strong><?= e(dt_id($last)) ?></strong></p>
  <?php if ($sum): ?><div class="table-wrap"><table class="table"><tbody><?php foreach ($labels as $k => $l): ?><tr><td><?= e($l) ?></td><td class="num"><?= (int) ($sum[$k] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  <?php else: ?><p><small>Belum pernah dijalankan.</small></p><?php endif; ?>
</div>
<?= $this->endSection() ?>
