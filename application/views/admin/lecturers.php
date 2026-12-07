<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit dosen' : 'Tambah dosen' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="name">Nama dosen (beserta gelar) <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($f['name']) ?>" required maxlength="120"></div>
    <div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> Aktif (muncul pada pencarian taruna)</label></div>
    <div class="form-group"><label for="username">Username login dosen</label><input type="text" id="username" name="username" value="<?= e($f['username']) ?>" maxlength="40" autocomplete="off" autocapitalize="none"></div>
    <div class="form-group"><label for="password">Password baru <?= $edit ? '(kosongkan bila tidak diganti)' : '' ?></label><input type="text" id="password" name="password" minlength="8" maxlength="64" autocomplete="off"></div>
    <div class="form-group"><label for="whatsapp">Nomor HP / WhatsApp dosen</label><input type="text" id="whatsapp" name="whatsapp" value="<?= e($f['whatsapp']) ?>" inputmode="tel" data-wa><div class="hint">Dipakai taruna untuk WhatsApp ke dosen.</div></div>
  </div>
  <div class="flex"><button class="btn btn-gold" type="submit">Simpan</button><?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/lecturers')) ?>">Batal</a><?php endif; ?></div>
</form>
<form class="card" method="post" data-confirm="Buat username dan password untuk semua dosen yang belum punya akun, lalu unduh daftarnya? Password hanya tampil di berkas unduhan ini.">
  <?= csrf_field() ?><input type="hidden" name="action" value="gen_accounts">
  <h3>Akun login dosen</h3>
  <p class="hint">Membuat username (dari nama) dan password acak untuk setiap dosen yang belum punya akun, lalu mengunduh daftarnya (CSV/Excel). Simpan berkas tersebut: password tersimpan terenkripsi dan tidak dapat dilihat lagi. Alamat login: <strong><?= e(url('dosen/login')) ?></strong></p>
  <button class="btn btn-gold" type="submit">Buat Akun Semua Dosen &amp; Unduh Daftar</button>
</form>
<details class="card"><summary><strong>Impor banyak dosen</strong></summary>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="import">
    <div class="form-group"><label for="names">Tempel daftar nama, satu nama per baris</label><textarea id="names" name="names" rows="8" maxlength="200000"></textarea>
      <div class="hint">Nama yang sudah ada dilewati. Maksimal 2.000 baris sekali impor.</div></div>
    <button class="btn btn-gold" type="submit">Impor</button></form>
</details>
<div class="card"><h2>Daftar dosen (<?= (int) $total ?>)</h2>
  <form method="get" class="inline-form"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama dosen" maxlength="60"><button class="btn btn-outline btn-sm" type="submit">Cari</button></form>
  <a class="btn btn-gold btn-sm" href="<?= e(url('admin/lecturers?export=xls' . ($q !== '' ? '&q=' . rawurlencode($q) : ''))) ?>">Ekspor Excel (.xls)</a>
  <div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Username</th><th>No. HP</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td>
    <td><?= $r['username'] ? e($r['username']) : '<small class="muted">-</small>' ?></td><td><?= $r['whatsapp'] ? e(wa_display($r['whatsapp'])) : '<small class="muted">-</small>' ?></td>
    <td><?= (int) $r['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
    <td><div class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/lecturers?edit=' . (int) $r['id'])) ?>">Edit</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-outline btn-sm"><?= (int) $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
      <?php if ($r['username']): ?><form method="post" data-confirm="Reset password <?= e($r['username']) ?>? Password baru akan ditampilkan sekali."><?= csrf_field() ?><input type="hidden" name="action" value="reset_pw"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-outline btn-sm">Reset Sandi</button></form><?php endif; ?>
      <form method="post" data-confirm="Hapus <?= e($r['name']) ?> dari daftar?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr>
  <?php endforeach; ?><?php if (! $rows): ?><tr><td colspan="5"><small>Tidak ada data.</small></td></tr><?php endif; ?></tbody></table></div>
  <?= pager_html($pg) ?>
</div>
<?= $this->endSection() ?>
