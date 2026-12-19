<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card no-print"><div class="card-head"><h2>Aset Pinjaman</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/loans')) ?>">&laquo; Data Peminjaman</a></div>
<?php if (can_do('loan_edit')): ?>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <?php if (count($owners) > 1): ?><div class="form-group"><label>Tempat</label><select name="owner"><?php foreach ($owners as $o): ?><option value="<?= e($o) ?>" <?= $place === $o ? 'selected' : '' ?>><?= e(LoanModel::OWNERS[$o]) ?></option><?php endforeach; ?></select></div>
  <?php else: ?><input type="hidden" name="owner" value="<?= e($owners[0]) ?>"><?php endif; ?>
  <div class="form-group"><label>Nama barang</label><input type="text" name="name" maxlength="160" required></div>
  <div class="form-group"><label>Stok</label><input type="number" name="stock" min="1" value="1"></div>
  <div class="form-group"><button class="btn btn-gold" type="submit">+ Tambah Barang</button></div>
</form>
<details><summary>Tambah banyak sekaligus</summary>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="bulk">
  <?php if (count($owners) > 1): ?><div class="form-group"><label>Tempat</label><select name="owner"><?php foreach ($owners as $o): ?><option value="<?= e($o) ?>"><?= e(LoanModel::OWNERS[$o]) ?></option><?php endforeach; ?></select></div>
  <?php else: ?><input type="hidden" name="owner" value="<?= e($owners[0]) ?>"><?php endif; ?>
  <div class="form-group"><label>Satu baris satu barang, format: Nama barang | stok</label><textarea name="lines" rows="6" placeholder="Webcam 3 | 1&#10;Proyektor Pi | 3"></textarea></div>
  <button class="btn" type="submit">Tambahkan</button></form></details>
<?php endif; ?></div>
<?php foreach ($items as $o => $list): ?>
<div class="card"><h3><?= e(LoanModel::OWNERS[$o]) ?> · <?= count($list) ?> barang</h3>
<?php if (!$list): ?><div class="empty">Belum ada barang.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Nama barang</th><th>Stok</th><th>Sedang dipinjam</th><th>Tersedia</th><th>Aktif</th><?php if (can_do('loan_edit')): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($list as $it): ?>
  <?php if (can_do('loan_edit')): ?>
  <tr><form method="post" id="li<?= (int) $it['id'] ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>"></form>
    <td><input form="li<?= (int) $it['id'] ?>" type="text" name="name" value="<?= e($it['name']) ?>" maxlength="160" required></td>
    <td><input form="li<?= (int) $it['id'] ?>" type="number" name="stock" min="0" value="<?= (int) $it['stock'] ?>" style="width:80px"></td>
    <td><?= (int) $it['used'] ?></td><td><?= max(0, (int) $it['stock'] - (int) $it['used']) ?></td>
    <td><input form="li<?= (int) $it['id'] ?>" type="checkbox" name="is_active" value="1" <?= (int) $it['is_active'] ? 'checked' : '' ?>></td>
    <td><div class="actions"><button form="li<?= (int) $it['id'] ?>" class="btn btn-sm btn-gold" type="submit">Simpan</button>
      <form method="post" data-confirm="Hapus barang ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>"><button class="btn btn-sm btn-outline">Hapus</button></form></div></td></tr>
  <?php else: ?>
  <tr><td><?= e($it['name']) ?></td><td><?= (int) $it['stock'] ?></td><td><?= (int) $it['used'] ?></td><td><?= max(0, (int) $it['stock'] - (int) $it['used']) ?></td><td><?= (int) $it['is_active'] ? 'Ya' : 'Tidak' ?></td></tr>
  <?php endif; ?>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endforeach; ?>
<?= $this->endSection() ?>
