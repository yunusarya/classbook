<?= $this->extend('layouts/dosen') ?>
<?= $this->section('content') ?>
<?php $hist = $mode === 'history'; $base = $hist ? 'dosen/history' : 'dosen/teaching'; ?>
<div class="card">
  <div class="card-head"><h2><?= e($title) ?> <small>(<?= (int) $pg['total'] ?>)</small></h2>
    <form method="get" class="flex" role="search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari mata kuliah, ruang, nama/NIM ketua kelas..." maxlength="100" style="min-width:240px" aria-label="Cari">
      <button class="btn btn-sm" type="submit">Cari</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= e(url($base)) ?>">Hapus</a><?php endif; ?>
    </form></div>
  <p class="muted"><?= $hist ? 'Kelas yang sudah berlangsung atau selesai, beserta status kehadiran Anda.' : 'Jadwal kelas yang memakai nama Anda sebagai dosen pengampu.' ?></p>
  <?php if (!$rows): ?><div class="empty"><?= $q !== '' ? 'Tidak ada data yang cocok.' : ($hist ? 'Belum ada riwayat mengajar.' : 'Belum ada jadwal mengajar mendatang.') ?></div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>Mata Kuliah</th><th>Kelas</th><th>Ketua kelas</th><th><?= $hist ? 'Kehadiran' : 'Status' ?></th></tr></thead><tbody>
  <?php foreach ($rows as $b): ?>
    <tr><td class="nowrap"><?= e(tgl_id($b['booking_date'])) ?></td><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td>
      <td><?= e($b['room_name']) ?><?= $b['campus'] ? '<br><small>' . e($b['campus']) . '</small>' : '' ?></td>
      <td><?= e($b['course_name'] ?: '-') ?><?= combined_badge($b) ?></td>
      <td><small><?= e($b['program_name'] ?: '-') ?> · Sem. <?= (int) $b['semester'] ?><?= $b['class_group'] ? ' · ' . e($b['class_group']) : '' ?></small></td>
      <td><?= borrower_link($b, 'dosen') ?> <small>(<?= e($b['nim']) ?>)</small> <?= wa_dosen_taruna_button($b) ?></td>
      <td><?php if ($hist): ?><?= $b['attendance'] ? '<span class="badge badge-' . ($b['attendance'] === 'hadir' ? 'ok' : ($b['attendance'] === 'tidak_hadir' ? 'danger' : 'warn')) . '">' . e(AttendanceModel::label($b['attendance'])) . '</span>' : '<span class="badge badge-muted">Belum dicek</span>' ?><?= $b['attendance_note'] ? '<br><small>' . e($b['attendance_note']) . '</small>' : '' ?><?php else: ?><?= status_badge($b['status']) ?><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?= pager_html($pg) ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
