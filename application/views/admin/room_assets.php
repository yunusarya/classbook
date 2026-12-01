<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<p><a class="btn btn-outline btn-sm" href="<?= e(url('admin/rooms')) ?>">&larr; Kembali ke daftar ruang</a></p>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit aset' : 'Tambah aset' ?> &middot; <?= e($room['name']) ?><?= $room['code'] ? ' <small>(' . e($room['code']) . ')</small>' : '' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="catalog_id">Jenis barang</label><select id="catalog_id" name="catalog_id"><option value="">- pilih -</option>
      <?php foreach ($catalog as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f['catalog_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['type'] !== '' ? ' (' . e($c['type']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="new_item">atau nama barang baru</label><input type="text" id="new_item" name="new_item" maxlength="100" value="<?= e(is_post() ? post('new_item') : '') ?>" placeholder="Contoh: Proyektor"></div>
    <div class="form-group"><label for="new_type">Jenis (untuk barang baru)</label><select id="new_type" name="new_type"><option value="">-</option><?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="qty">Jumlah</label><input type="number" id="qty" name="qty" min="1" max="9999" value="<?= e($f['qty']) ?>" required></div>
    <div class="form-group"><label for="brand">Merk</label><input type="text" id="brand" name="brand" maxlength="60" value="<?= e($f['brand']) ?>"></div>
    <div class="form-group"><label for="condition_status">Kondisi</label><select id="condition_status" name="condition_status"><?php foreach (RoomAssetModel::CONDITIONS as $c): ?><option value="<?= e($c) ?>" <?= $f['condition'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="year_bought">Tahun beli</label><input type="number" id="year_bought" name="year_bought" min="1950" max="2100" value="<?= e($f['year']) ?>"></div>
    <div class="form-group"><label for="note">Keterangan</label><input type="text" id="note" name="note" maxlength="160" value="<?= e($f['note']) ?>"></div>
  </div>
  <div class="flex"><button class="btn btn-gold" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah' ?></button><?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/room_assets?room_id=' . (int) $room['id'])) ?>">Batal</a><?php endif; ?></div>
</form>
<div class="card"><h2>Isi ruang (<?= count($items) ?> baris)</h2>
<?php if (! $items): ?><div class="empty">Belum ada aset di ruang ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Jenis</th><th class="num">Jumlah</th><th>Merk</th><th>Kondisi</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($items as $it): ?><tr><td><strong><?= e($it['item_name']) ?></strong><?= (int) ($it['source_id'] ?? 0) > 0 ? ' <span class="badge badge-muted" title="Dikelola oleh sinkronisasi; perubahan manual akan tertimpa">dari portal</span>' : '' ?></td><td><?= e($it['item_type'] ?: '-') ?></td><td class="num"><?= (int) $it['qty'] ?></td>
    <td><?= e(trim((string) $it['brand']) !== '' && trim($it['brand']) !== '-' ? $it['brand'] : '-') ?></td>
    <td><?= $it['condition_status'] === 'Terpakai' ? '<span class="badge badge-ok">Terpakai</span>' : '<span class="badge badge-muted">' . e($it['condition_status']) . '</span>' ?></td>
    <td><?= e($it['note'] ?: '-') ?></td>
    <td><div class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/room_assets?room_id=' . (int) $room['id'] . '&edit=' . (int) $it['id'])) ?>">Edit</a>
      <form method="post" data-confirm="Hapus <?= e($it['item_name']) ?> dari ruang ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php endif; ?></div>
<?= $this->endSection() ?>
