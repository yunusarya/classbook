<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="alert alert-info">NIM, nama, kelas, semester, dan nomor WhatsApp adalah identitas baku. Tambahkan field lain di sini (mis. Angkatan, Resimen, No. Kamar, Dosen Wali) — otomatis muncul pada pendaftaran taruna, profil, tiket, edit data, dan ekspor laporan.</div>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit field: ' . e($edit['label']) : 'Tambah field identitas baru' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="label">Label field <span class="req">*</span></label><input type="text" id="label" name="label" value="<?= e($f['label']) ?>" required maxlength="100" placeholder="Contoh: Angkatan"></div>
    <div class="form-group"><label for="field_type">Tipe isian</label>
      <select id="field_type" name="field_type"><?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['field_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="sort_order">Urutan tampil</label><input type="number" id="sort_order" name="sort_order" value="<?= e($f['sort_order']) ?>"></div>
  </div>
  <div class="form-group"><label for="options">Opsi pilihan (khusus tipe "Pilihan", satu opsi per baris)</label>
    <textarea id="options" name="options" rows="4" placeholder="Opsi 1&#10;Opsi 2"><?= e($f['options']) ?></textarea></div>
  <div class="checks mb">
    <label><input type="checkbox" name="is_required" value="1" <?= $f['is_required'] ? 'checked' : '' ?>> Wajib diisi</label>
    <label><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> Aktif (ditampilkan)</label>
  </div>
  <div class="flex"><button class="btn btn-gold" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Field' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/fields.php')) ?>">Batal</a><?php endif; ?></div>
</form>

<div class="card">
  <h2>Field tambahan</h2>
  <?php if (!$fields): ?><div class="empty">Belum ada field tambahan.</div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Urutan</th><th>Label</th><th>Tipe</th><th>Wajib</th><th class="num">Terisi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($fields as $x): ?>
      <tr><td><?= (int) $x['sort_order'] ?></td><td><strong><?= e($x['label']) ?></strong><?= $x['field_type'] === 'select' ? '<br><small>' . e(implode(', ', field_options($x))) . '</small>' : '' ?></td>
        <td><?= e($types[$x['field_type']] ?? $x['field_type']) ?></td><td><?= $x['is_required'] ? 'Ya' : 'Tidak' ?></td><td class="num"><?= (int) $x['filled'] ?></td>
        <td><?= $x['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(url('admin/fields.php?edit=' . (int) $x['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="btn btn-outline btn-sm"><?= $x['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="Hapus field <?= e($x['label']) ?> beserta seluruh isian taruna? Tindakan ini tidak dapat dibatalkan."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
        </div></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
