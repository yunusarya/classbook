<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div class="card">
  <h2>Pinjam Barang</h2>
  <p class="hint">Pilih tempat peminjaman. Barang boleh dibawa setelah pengajuan disetujui admin.</p>
  <div class="flex">
    <?php foreach (LoanModel::OWNERS as $k => $label): ?>
      <a class="btn <?= $place === $k ? '' : 'btn-outline' ?>" href="<?= e(url('taruna/loan?place=' . $k)) ?>">Pinjam di <?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php if ($place !== ''): ?>
<div class="card">
  <h3>Barang di <?= e(LoanModel::OWNERS[$place]) ?></h3>
  <?php if (!$items): ?><div class="empty">Belum ada daftar barang di <?= e(LoanModel::OWNERS[$place]) ?>.</div><?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <div class="form-group"><label for="item_id">Barang</label>
      <select name="item_id" id="item_id" required><option value="">— Pilih barang —</option>
      <?php foreach ($items as $it): $free = (int) $it['stock'] - (int) $it['used']; ?>
        <option value="<?= (int) $it['id'] ?>" <?= $free < 1 ? 'disabled' : '' ?>><?= e($it['name']) ?> (Stok: <?= $free ?>)<?= $free < 1 ? ' - TIDAK TERSEDIA' : '' ?></option>
      <?php endforeach; ?></select></div>
    <div class="form-group"><label for="qty">Jumlah</label><input type="number" name="qty" id="qty" min="1" max="20" value="1" required></div>
    <div class="form-group"><label for="note">Keperluan (opsional)</label><input type="text" name="note" id="note" maxlength="200" placeholder="Contoh: kuliah Kelas Nautika A, ruang Sabang 201"></div>
    <button class="btn btn-gold" type="submit">Ajukan Pinjaman</button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="card"><h3>Peminjaman Sedang Berjalan</h3>
<?php if (!$running): ?><div class="empty">Tidak ada pinjaman yang sedang berjalan.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Barang</th><th>Tempat</th><th>Waktu pinjam</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($running as $l): ?>
  <tr><td><?= e($l['code']) ?></td><td><?= e($l['item_name']) ?><?= (int) $l['qty'] > 1 ? ' &times; ' . (int) $l['qty'] : '' ?></td><td><?= e(LoanModel::OWNERS[$l['owner']] ?? $l['owner']) ?></td>
    <td class="nowrap"><?= e(dt_id($l['approved_at'] ?: $l['requested_at'])) ?></td><td><?= loan_status_badge($l['status']) ?></td>
    <td><?php if ($l['status'] === 'pending'): ?><form method="post" data-confirm="Batalkan pengajuan ini?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><button class="btn btn-danger btn-sm">Batalkan</button></form><?php else: ?><small>Kembalikan ke <?= e(LoanModel::OWNERS[$l['owner']] ?? '') ?></small><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<div class="card"><h3>Riwayat Peminjaman</h3>
<?php if (!$history): ?><div class="empty">Belum ada riwayat peminjaman.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Barang</th><th>Tempat</th><th>Dipinjam</th><th>Kembali</th><th>Status</th></tr></thead><tbody>
<?php foreach ($history as $l): ?>
  <tr><td><?= e($l['code']) ?></td><td><?= e($l['item_name']) ?><?= (int) $l['qty'] > 1 ? ' &times; ' . (int) $l['qty'] : '' ?></td><td><?= e(LoanModel::OWNERS[$l['owner']] ?? $l['owner']) ?></td>
    <td class="nowrap"><?= e(dt_id($l['approved_at'] ?: $l['requested_at'])) ?></td><td class="nowrap"><?= $l['returned_at'] ? e(dt_id($l['returned_at'])) : '-' ?></td><td><?= loan_status_badge($l['status']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?= $this->endSection() ?>
