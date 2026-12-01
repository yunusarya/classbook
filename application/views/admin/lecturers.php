<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit dosen' : 'Tambah dosen' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="name">Nama dosen (beserta gelar) <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($f['name']) ?>" required maxlength="120"></div>
    <div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> Aktif (muncul pada pencarian taruna)</label></div>
  </div>
  <div class="flex"><button class="btn btn-gold" type="submit">Simpan</button><?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/lecturers')) ?>">Batal</a><?php endif; ?></div>
</form>
<details class="card"><summary><strong>Impor banyak dosen</strong></summary>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="import">
    <div class="form-group"><label for="names">Tempel daftar nama, satu nama per baris</label><textarea id="names" name="names" rows="8" maxlength="200000"></textarea>
      <div class="hint">Nama yang sudah ada dilewati. Maksimal 2.000 baris sekali impor.</div></div>
    <button class="btn btn-gold" type="submit">Impor</button></form>
</details>
<div class="card"><h2>Daftar dosen (<?= (int) $total ?>)</h2>
  <form method="get" class="inline-form"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama dosen" maxlength="60"><button class="btn btn-outline btn-sm" type="submit">Cari</button></form>
  <div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['name']) ?></strong></td>
    <td><?= (int) $r['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
    <td><div class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/lecturers?edit=' . (int) $r['id'])) ?>">Edit</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-outline btn-sm"><?= (int) $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
      <form method="post" data-confirm="Hapus <?= e($r['name']) ?> dari daftar?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr>
  <?php endforeach; ?><?php if (! $rows): ?><tr><td colspan="3"><small>Tidak ada data.</small></td></tr><?php endif; ?></tbody></table></div>
  <?= pager_html($pg) ?>
</div>
<?= $this->endSection() ?>
