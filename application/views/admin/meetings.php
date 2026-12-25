<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get"><div class="filters">
  <div class="form-group"><label>Cari (perihal / tempat / dosen)</label><input type="search" name="q" value="<?= e($f['q']) ?>"></div>
  <div class="form-group"><label>Dari tanggal</label><?= dmy_input('from', $f['from'], 'f_from') ?></div>
  <div class="form-group"><label>Sampai tanggal</label><?= dmy_input('to', $f['to'], 'f_to') ?></div>
  <div class="form-group"><label>Status</label><select name="status"><option value="">Semua</option><?php foreach (MeetingModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/meetings')) ?>">Reset</a></div>
</div></form>
<div class="card"><div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> undangan rapat</h2>
  <?php if (can_do('meeting_edit')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('admin/meeting_form')) ?>">+ Buat Undangan Rapat</a><?php endif; ?></div>
<?php if (!$rows): ?><div class="empty">Belum ada undangan rapat.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Hari &amp; Jam</th><th>Perihal</th><th>Tempat</th><th>Diundang</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $x): $names = array_column($inv[(int) $x['id']] ?? array(), 'lecturer_name'); ?>
  <tr><td class="nowrap"><?= e(tgl_id($x['meet_date'])) ?><br><strong><?= e(hm($x['start_time'])) ?>–<?= e(hm($x['end_time'])) ?></strong></td>
    <td><?= e($x['subject']) ?></td><td><?= e($x['place']) ?></td>
    <td><small><?= (int) $x['n_inv'] ?> dosen<?= $names ? ': ' . e(implode(', ', array_slice($names, 0, 3))) . (count($names) > 3 ? ', …' : '') : '' ?></small></td>
    <td><?= meeting_status_badge($x['status']) ?></td>
    <td><div class="actions"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/meeting_detail?id=' . (int) $x['id'])) ?>">Detail &amp; WA</a>
    <?php if (can_do('meeting_edit')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/meeting_form?id=' . (int) $x['id'])) ?>">Edit</a>
      <?php if ($x['status'] === 'terjadwal'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="selesai"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-ok btn-sm">Selesai</button></form><?php endif; ?>
      <form method="post" data-confirm="Hapus undangan rapat ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-outline btn-sm">Hapus</button></form><?php endif; ?>
    </div></td></tr>
<?php endforeach; ?></tbody></table></div><?= pager_html($pg) ?><?php endif; ?></div>
<?= $this->endSection() ?>
