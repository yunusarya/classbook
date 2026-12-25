<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get"><div class="filters">
  <div class="form-group"><label>Cari (nama / NIM / judul / penguji)</label><input type="search" name="q" value="<?= e($f['q']) ?>"></div>
  <div class="form-group"><label>Dari tanggal</label><?= dmy_input('from', $f['from'], 'f_from') ?></div>
  <div class="form-group"><label>Sampai tanggal</label><?= dmy_input('to', $f['to'], 'f_to') ?></div>
  <div class="form-group"><label>Prodi</label><select name="program"><option value="">Semua</option><?php foreach ($programs as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f['program'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Ruang</label><select name="room"><option value="">Semua</option><?php foreach (ExamModel::ROOMS as $k => $l): ?><option value="<?= $k ?>" <?= (int) $f['room'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Status</label><select name="status"><option value="">Semua</option><?php foreach (ExamModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/exams')) ?>">Reset</a></div>
</div></form>
<div class="card"><div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> jadwal ujian</h2>
  <div class="flex"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/exam_dashboard')) ?>">Dashboard</a>
  <?php if (can_do('exam_edit')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/exam_report')) ?>">Lapor Kerusakan Ruang</a><?php endif; ?>
  <?php if (can_do('exam_edit')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('admin/exam_form')) ?>">+ Tambah Jadwal Ujian</a><?php endif; ?></div></div>
<?php if (!$rows): ?><div class="empty">Belum ada jadwal ujian.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Tanggal &amp; Jam</th><th>Ruang</th><th>Mahasiswa</th><th>Judul</th><th>Dosen Penguji</th><th>Pemberitahuan WA</th><th>Status</th><?php if (can_do('exam_edit')): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $x): ?>
  <tr><td class="nowrap"><?= e(tgl_id($x['exam_date'])) ?><br><strong><?= e(hm($x['start_time'])) ?>–<?= e(hm($x['end_time'])) ?></strong></td>
    <td><?= e(ExamModel::ROOMS[(int) $x['room']] ?? '-') ?></td>
    <td><strong><?= e($x['student_name']) ?></strong><br><small><?= e($x['nim']) ?> · <?= e($x['program_name'] ?: '-') ?></small></td>
    <td><?= e($x['title']) ?></td>
    <td><small>1. <?= e($x['ex1_name']) ?><br>2. <?= e($x['ex2_name']) ?><?= $x['ex3_name'] ? '<br>3. ' . e($x['ex3_name']) : '' ?></small></td>
    <td><?= exam_wa_buttons($x) ?></td><td><?= exam_status_badge($x['status']) ?></td>
    <?php if (can_do('exam_edit')): ?><td><div class="actions">
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/exam_form?id=' . (int) $x['id'])) ?>">Edit</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/exam_report?exam=' . (int) $x['id'])) ?>">Lapor Kerusakan</a>
      <?php if ($x['status'] === 'terjadwal'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="selesai"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-ok btn-sm">Selesai</button></form><?php endif; ?>
      <form method="post" data-confirm="Hapus jadwal ujian ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input type="hidden" name="qs" value="<?= e($curQs) ?>"><button class="btn btn-outline btn-sm">Hapus</button></form>
    </div></td><?php endif; ?></tr>
<?php endforeach; ?></tbody></table></div><?= pager_html($pg) ?><?php endif; ?></div>
<?= $this->endSection() ?>
