<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get"><div class="filters">
  <div class="form-group"><label>Cari (NIM / nama / barang / kode)</label><input type="search" name="q" value="<?= e($q) ?>"></div>
  <?php if (count($owners) > 1): ?><div class="form-group"><label>Tempat</label><select name="place"><option value="">Semua</option>
    <?php foreach ($owners as $o): ?><option value="<?= e($o) ?>" <?= $place === $o ? 'selected' : '' ?>><?= e(LoanModel::OWNERS[$o]) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="form-group"><label>Status</label><select name="status">
    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Berjalan (menunggu + dipinjam)</option><option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua</option>
    <?php foreach (LoanModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/loans')) ?>">Reset</a></div>
</div></form>
<div class="card"><div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> pinjaman</h2>
  <div class="flex"><?php if (can_do('loandash_view')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/loan_dashboard')) ?>">Dashboard Peminjaman</a><?php endif; ?>
  <a class="btn btn-gold btn-sm" href="<?= e(url('admin/loan_items')) ?>">Aset Pinjaman</a></div></div>
<?php if (!$rows): ?><div class="empty">Tidak ada data pinjaman.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Kelas</th><th>Barang</th><th>Tempat</th><th>Waktu Peminjaman</th><th>No WA</th><th>Jam Kembali</th><th>Status</th><?php if (can_do('loan_edit')): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $i => $l):
    $msg = 'Halo ' . $l['taruna_name'] . ', terkait peminjaman ' . $l['item_name'] . ' (' . $l['code'] . ') di ' . setting('app_name', 'AMNI ClassBook') . '. '; ?>
  <tr><td><?= $pg['offset'] + $i + 1 ?></td><td><?= e($l['nim']) ?></td><td><?= e($l['taruna_name']) ?></td><td><?= e($l['program_name'] ?: '-') ?></td><td><?= e($l['class_group'] ?: '-') ?></td>
    <td><?= e($l['item_name']) ?><?= (int) $l['qty'] > 1 ? ' &times; ' . (int) $l['qty'] : '' ?><?= $l['note'] ? '<br><small>' . e($l['note']) . '</small>' : '' ?></td>
    <td><?= e(LoanModel::OWNERS[$l['owner']] ?? $l['owner']) ?></td>
    <td class="nowrap"><?= e(dt_id($l['approved_at'] ?: $l['requested_at'])) ?></td>
    <td class="nowrap"><?= e($l['whatsapp'] ?: '-') ?> <?= wa_icon_button($l['whatsapp'], $msg, 'Kirim WhatsApp ke ' . $l['taruna_name']) ?></td>
    <td class="nowrap"><?= $l['returned_at'] ? e(dt_id($l['returned_at'])) : '-' ?></td><td><?= loan_status_badge($l['status']) ?></td>
    <?php if (can_do('loan_edit')): ?><td><div class="actions">
      <?php $h = csrf_field() . '<input type="hidden" name="id" value="' . (int) $l['id'] . '"><input type="hidden" name="qs" value="' . e($curQs) . '">'; ?>
      <?php if ($l['status'] === 'pending'): ?>
        <form method="post"><?= $h ?><input type="hidden" name="action" value="approve"><button class="btn btn-ok btn-sm">Setujui</button></form>
        <form method="post" data-confirm="Tolak pinjaman <?= e($l['code']) ?>?"><?= $h ?><input type="hidden" name="action" value="reject"><button class="btn btn-danger btn-sm">Tolak</button></form>
      <?php elseif ($l['status'] === 'approved'): ?>
        <form method="post" data-confirm="Tandai barang sudah dikembalikan (Clear)?"><?= $h ?><input type="hidden" name="action" value="return"><button class="btn btn-ok btn-sm">Clear</button></form>
      <?php endif; ?>
      <?php if (Roles::of(CbAuth::admin()) === Roles::ADMIN): ?><form method="post" data-confirm="Hapus data pinjaman ini?"><?= $h ?><input type="hidden" name="action" value="delete"><button class="btn btn-outline btn-sm">Hapus</button></form><?php endif; ?>
    </div></td><?php endif; ?></tr>
<?php endforeach; ?></tbody></table></div><?= pager_html($pg) ?><?php endif; ?></div>
<?= $this->endSection() ?>
