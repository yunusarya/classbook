<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get"><div class="filters">
  <div class="form-group"><label>Cari (ruang / barang / pelapor / catatan)</label><input type="search" name="q" value="<?= e($q) ?>"></div>
  <div class="form-group"><label>Status</label><select name="status">
    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Belum selesai</option><option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua</option>
    <?php foreach (DamageReportModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/damage_reports')) ?>">Reset</a></div>
</div></form>
<div class="card"><div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> laporan</h2><?php if (can_do('damagedash_view')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/damage_dashboard')) ?>">Dashboard Kerusakan</a><?php endif; ?></div>
<?php if (!$rows): ?><div class="empty">Tidak ada laporan.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Ruang &amp; Barang</th><th>Catatan pelapor</th><th>Pelapor</th><th>Status &amp; tanggapan</th></tr></thead><tbody>
<?php foreach ($rows as $r):
    $msg = 'Halo ' . $r['reporter_name'] . ', terkait laporan Anda tentang ' . $r['item_label'] . ' di ' . $r['room_name'] . ' (' . DamageReportModel::STATUSES[$r['status']] . ') di ' . setting('app_name', 'AMNI ClassBook') . '.'; ?>
  <tr><td class="nowrap"><?= e(dt_id($r['created_at'])) ?></td>
    <td><strong><?= e($r['room_name']) ?></strong><br><?= e($r['item_label']) ?><?= $r['asset_condition'] === 'Rusak' ? ' <span class="badge badge-bad">Aset: Rusak</span>' : '' ?></td>
    <td><?= e($r['note']) ?></td>
    <td><?= e($r['reporter_name']) ?><br><small><?= e($r['reporter_nim']) ?></small> <?= wa_icon_button($r['whatsapp'], $msg, 'Kirim WhatsApp ke ' . $r['reporter_name']) ?></td>
    <?php if (!can_do('damage_edit')): ?><td><span class="badge badge-info"><?= e(DamageReportModel::STATUSES[$r['status']]) ?></span><?= $r['admin_note'] !== '' && $r['admin_note'] !== null ? '<br><small>' . e($r['admin_note']) . '</small>' : '' ?></td></tr>
    <?php continue; endif; ?>
    <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>">
      <select name="status"><?php foreach (DamageReportModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <?php if ($r['asset_id']): ?><select name="asset_condition" title="Kondisi aset di daftar isi ruang"><option value="">Kondisi aset: tetap</option><option value="Rusak">Tandai aset Rusak</option><option value="Terpakai">Tandai aset normal</option></select><?php endif; ?>
      <input type="text" name="admin_note" maxlength="300" value="<?= e($r['admin_note']) ?>" placeholder="Tanggapan / tindakan">
      <button class="btn btn-sm btn-gold" type="submit">Simpan</button></form>
      <form method="post" data-confirm="Hapus laporan ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div><?= pager_html($pg) ?><?php endif; ?></div>
<?= $this->endSection() ?>
