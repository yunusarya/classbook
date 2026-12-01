<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit gedung: ' . e($edit['name']) : 'Tambah gedung' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="name">Nama gedung <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($f['name']) ?>" required maxlength="100"></div>
    <div class="form-group"><label for="campus">Kampus</label><select id="campus" name="campus"><option value="">Belum ditentukan</option>
      <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $f['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-group"><label class="check"><input type="checkbox" name="apply_campus" value="1"> Terapkan kampus ini ke semua ruang di gedung ini</label>
    <div class="hint">Mengganti kampus yang sudah diisi pada ruang-ruang tersebut. Ruang tanpa kampus muncul bagi semua taruna.</div></div>
  <div class="flex"><button class="btn btn-gold" type="submit">Simpan</button><?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/buildings')) ?>">Batal</a><?php endif; ?></div>
</form>
<div class="card"><h2>Daftar gedung (<?= count($rows) ?>)</h2>
  <div class="table-wrap"><table class="table"><thead><tr><th>Gedung</th><th>Kampus</th><th class="num">Ruang</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $b): ?><tr><td><strong><?= e($b['name']) ?></strong></td>
    <td><?= $b['campus'] ? '<span class="chip">' . e($b['campus']) . '</span>' : '<small>-</small>' ?></td>
    <td class="num"><a href="<?= e(url('admin/rooms?building=' . (int) $b['id'])) ?>"><?= (int) $b['room_count'] ?></a></td>
    <td><div class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/buildings?edit=' . (int) $b['id'])) ?>">Edit</a>
      <form method="post" data-confirm="Hapus gedung <?= e($b['name']) ?>? Ruang di dalamnya tidak ikut terhapus."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div>
<?= $this->endSection() ?>
