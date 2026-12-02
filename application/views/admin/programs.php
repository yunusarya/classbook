<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit kelas: ' . e($edit['name']) : 'Tambah kelas taruna baru' ?></h2>
  <p class="hint" style="margin-top:-6px">Program studi adalah pilihan pada identitas peminjam (mis. Nautika, MPLM, Teknika). Kelas A–G dipilih terpisah oleh taruna saat registrasi.</p>
  <div class="form-grid">
    <div class="form-group"><label for="name">Nama kelas <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($f['name']) ?>" required maxlength="100"></div>
    <div class="form-group"><label for="sort_order">Urutan tampil</label><input type="number" id="sort_order" name="sort_order" value="<?= e($f['sort_order']) ?>"></div>
  </div>
  <div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> Aktif (muncul pada pendaftaran)</label></div>
  <div class="flex"><button class="btn btn-gold" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Program Studi' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/programs.php')) ?>">Batal</a><?php endif; ?></div>
</form>

<div class="card">
  <h2>Daftar kelas taruna</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Urutan</th><th>Program Studi</th><th class="num">Jumlah taruna</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($programs as $p): ?>
      <tr><td><?= (int) $p['sort_order'] ?></td><td><strong><?= e($p['name']) ?></strong></td><td class="num"><?= (int) $p['taruna_count'] ?></td>
        <td><?= $p['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(url('admin/programs.php?edit=' . (int) $p['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-outline btn-sm"><?= $p['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="Hapus kelas <?= e($p['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
        </div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?= $this->endSection() ?>
