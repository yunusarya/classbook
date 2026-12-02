<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $label = bulan_id((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4); $tot = ['sessions' => 0, 'hadir' => 0, 'tidak' => 0, 'diganti' => 0, 'belum' => 0]; foreach ($rows as $r) { foreach ($tot as $k => $_) { $tot[$k] += (int) $r[$k]; } } ?>
<div class="card">
  <div class="card-head"><h2>Rekap kehadiran dosen · <?= e($label) ?></h2>
    <form method="get" class="flex"><input type="month" name="month" value="<?= e($month) ?>" style="width:auto"><button class="btn btn-sm" type="submit">Tampilkan</button>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/attendance_recap?month=' . $month . '&export=csv')) ?>">Ekspor CSV</a>
      <a class="btn btn-gold btn-sm" target="_blank" rel="noopener" href="<?= e(url('admin/attendance_print?month=' . $month)) ?>">Cetak Rekap</a></form></div>
  <p class="muted">Jadwal = sesi booking disetujui yang memuat nama dosen. Hadir/Tidak hadir berasal dari menu Kehadiran Dosen. Sesi yang belum dicek tidak dihitung sebagai hadir.</p>
  <div class="flex" style="gap:10px;flex-wrap:wrap"><span class="badge badge-muted">Dosen: <?= count($rows) ?></span><span class="badge badge-muted">Sesi terjadwal: <?= $tot['sessions'] ?></span><span class="badge badge-ok">Hadir: <?= $tot['hadir'] ?></span><span class="badge badge-danger">Tidak hadir: <?= $tot['tidak'] ?></span><span class="badge badge-warn">Diganti: <?= $tot['diganti'] ?></span><span class="badge badge-muted">Belum dicek: <?= $tot['belum'] ?></span></div>
  <?php if (!$rows): ?><div class="empty">Tidak ada jadwal berdosen pada bulan ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Dosen</th><th class="num">Jadwal</th><th class="num">Hadir (masuk)</th><th class="num">Tidak hadir</th><th class="num">Diganti</th><th class="num">Belum dicek</th><th class="num">Hari masuk</th><th class="num">Jam hadir</th><th class="num">Kehadiran</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rows as $r): $i++; $chk = (int) $r['hadir'] + (int) $r['tidak'] + (int) $r['diganti']; ?>
    <tr><td><?= $i ?></td><td><a href="<?= e(url('admin/attendance_recap?month=' . $month . '&lecturer=' . rawurlencode($r['name']))) ?>#detail"><strong><?= e($r['name']) ?></strong></a></td>
      <td class="num"><?= (int) $r['sessions'] ?></td><td class="num"><strong><?= (int) $r['hadir'] ?></strong></td><td class="num"><?= (int) $r['tidak'] ?></td><td class="num"><?= (int) $r['diganti'] ?></td><td class="num"><?= (int) $r['belum'] ?></td>
      <td class="num"><?= (int) $r['hari_hadir'] ?></td><td class="num"><?= e(fmt_hours((float) $r['jam_hadir'])) ?></td><td class="num"><?= $chk ? round($r['hadir'] / $chk * 100) . '%' : '-' ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php if ($name !== ''): ?>
<div class="card" id="detail"><h3>Rincian <?= e($name) ?> · <?= e($label) ?></h3>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Mata kuliah</th><th>Ruang</th><th>Status</th><th>Catatan</th><th>Sumber</th></tr></thead><tbody>
  <?php foreach ($detail as $d): ?><tr><td><?= e(tgl_id($d['booking_date'])) ?></td><td class="nowrap"><?= e(hm($d['start_time'])) ?>–<?= e(hm($d['end_time'])) ?></td><td><?= e($d['course_name'] ?: '-') ?></td><td><?= e($d['room_name']) ?></td><td><?= e(AttendanceModel::label($d['attendance'])) ?></td><td><?= e($d['attendance_note'] ?? '') ?><?= !empty($d['replacement_date']) ? ' (pengganti: ' . e(tgl_pendek($d['replacement_date'])) . ')' : '' ?></td><td><?= $d['attendance_source'] === 'taruna' ? 'Taruna' : ($d['attendance_source'] === 'admin' ? 'Admin' : '-') ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>
<?= $this->endSection() ?>
