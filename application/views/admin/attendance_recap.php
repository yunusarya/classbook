<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $tot = ['sessions' => 0, 'hadir' => 0, 'tidak' => 0, 'diganti' => 0, 'belum' => 0]; foreach ($rows as $r) { foreach ($tot as $k => $_) { $tot[$k] += (int) $r[$k]; } }
$isRange = strpos($qs, 'from=') === 0; $sq = $status !== '' ? '&status=' . $status : '';
$stLabel = ['hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir', 'diganti' => 'Diganti', 'belum' => 'Belum dicek']; ?>
<div class="card">
  <h2>Laporan dosen · <?= e($label) ?></h2>
  <form method="get" class="form-grid no-print" style="align-items:end">
    <div class="form-group"><label for="month">Rekap bulanan</label><input type="month" id="month" name="month" value="<?= e($month) ?>"></div>
    <div class="form-group"><label for="from">atau pilih tanggal: dari</label><?= dmy_input('from', $isRange ? $from : '', 'from') ?></div>
    <div class="form-group"><label for="to">sampai</label><?= dmy_input('to', $isRange ? $to : '', 'to') ?></div>
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <div class="form-group"><button class="btn" type="submit">Tampilkan</button></div>
  </form>
  <div class="flex no-print" style="gap:8px;flex-wrap:wrap;margin:6px 0">
    <a class="btn btn-gold btn-sm" href="<?= e(url('admin/attendance_recap?' . $qs . '&export=xls' . $sq . ($name !== '' ? '&lecturer=' . rawurlencode($name) : ''))) ?>">Ekspor Excel (.xls)</a>
    <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="<?= e(url('admin/attendance_print?' . $qs)) ?>">Cetak Rekap</a>
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/attendance_recap?' . $qs . '&lecturer=*#detail')) ?>">Riwayat semua dosen</a>
  </div>
  <p class="muted">Isi bulan untuk rekap bulanan, atau isi <strong>dari</strong> dan <strong>sampai</strong> untuk rentang tanggal (tanggal mengalahkan bulan). Klik nama dosen untuk melihat riwayat mengajarnya. Jadwal = sesi booking disetujui/selesai yang memuat nama dosen; <strong>kelas gabungan dihitung sebanyak kelas yang digabung</strong> (misalnya Nautika F + G = 2 kehadiran); sesi yang belum dicek tidak dihitung hadir.</p>
  <div class="flex" style="gap:10px;flex-wrap:wrap"><a class="badge badge-muted filter-badge<?= $status === '' ? ' is-active' : '' ?>" href="<?= e(url('admin/attendance_recap?' . $qs)) ?>">Semua dosen: <?= $status === '' ? count($rows) : '' ?></a>
    <?php foreach ([['hadir', 'badge-ok', 'Hadir', $tot['hadir']], ['tidak_hadir', 'badge-danger', 'Tidak hadir', $tot['tidak']], ['diganti', 'badge-warn', 'Diganti', $tot['diganti']], ['belum', 'badge-muted', 'Belum dicek', $tot['belum']]] as $f): ?>
    <a class="badge <?= $f[1] ?> filter-badge<?= $status === $f[0] ? ' is-active' : '' ?>" href="<?= e(url('admin/attendance_recap?' . $qs . '&status=' . $f[0] . '#detail')) ?>"><?= $f[2] ?><?= $status === '' || $status === $f[0] ? ': ' . $f[3] : '' ?></a><?php endforeach; ?>
    <span class="badge badge-muted">Dosen: <?= count($rows) ?></span><span class="badge badge-muted">Sesi kelas terjadwal: <?= $tot['sessions'] ?></span></div>
  <?php if ($status !== ''): ?><p class="muted">Filter aktif: <strong><?= e($stLabel[$status]) ?></strong> — hanya dosen yang memiliki sesi berstatus ini; rincian sesinya ada di bawah. Klik &ldquo;Semua dosen&rdquo; untuk menghapus filter.</p><?php endif; ?>
  <?php if (!$rows): ?><div class="empty">Tidak ada jadwal berdosen pada periode ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Dosen</th><th class="num">Jadwal (kelas)</th><th class="num">Mata kuliah</th><th class="num">Hadir (masuk)</th><th class="num">Tidak hadir</th><th class="num">Diganti</th><th class="num">Belum dicek</th><th class="num">Hari masuk</th><th class="num">Jam hadir</th><th class="num">Kehadiran</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rows as $r): $i++; $chk = (int) $r['hadir'] + (int) $r['tidak'] + (int) $r['diganti']; ?>
    <tr><td><?= $i ?></td><td><a href="<?= e(url('admin/attendance_recap?' . $qs . $sq . '&lecturer=' . rawurlencode($r['name']))) ?>#detail"><strong><?= e($r['name']) ?></strong></a></td>
      <td class="num"><?= (int) $r['sessions'] ?></td><td class="num"><?= (int) $r['matkul'] ?></td><td class="num"><strong><?= (int) $r['hadir'] ?></strong></td><td class="num"><?= (int) $r['tidak'] ?></td><td class="num"><?= (int) $r['diganti'] ?></td><td class="num"><?= (int) $r['belum'] ?></td>
      <td class="num"><?= (int) $r['hari_hadir'] ?></td><td class="num"><?= e(fmt_hours((float) $r['jam_hadir'])) ?></td><td class="num"><?= $chk ? round($r['hadir'] / $chk * 100) . '%' : '-' ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php if ($name !== ''): ?>
<div class="card" id="detail"><h3>Riwayat mengajar · <?= $name === '*' ? 'semua dosen' : e($name) ?><?= $status !== '' ? ' · ' . e($stLabel[$status]) : '' ?> · <?= e($label) ?> <small>(<?= count($detail) ?> sesi)</small></h3>
  <?php if (!$detail): ?><div class="empty">Tidak ada riwayat pada periode ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><?php if ($name === '*'): ?><th>Dosen</th><?php endif; ?><th>Tanggal</th><th>Jam</th><th>Mata kuliah</th><th>Kelas</th><th>Ruang</th><th>Ketua kelas</th><th>Kehadiran</th><th>Catatan</th></tr></thead><tbody>
  <?php foreach ($detail as $d): ?><tr><?php if ($name === '*'): ?><td><?= e($d['lecturer_name']) ?></td><?php endif; ?>
    <td class="nowrap"><?= e(tgl_id($d['booking_date'])) ?></td><td class="nowrap"><?= e(hm($d['start_time'])) ?>–<?= e(hm($d['end_time'])) ?></td><td><?= e($d['course_name'] ?: '-') ?></td>
    <td><small><?= e(AttendanceModel::kelasLabel($d)) ?></small></td><td><?= e($d['room_name']) ?><?= $d['campus'] ? '<br><small>' . e($d['campus']) . '</small>' : '' ?></td>
    <td><?= e($d['taruna_name']) ?> <small>(<?= e($d['nim']) ?>)</small> <?= wa_booking_admin_button($d) ?></td>
    <td><?= e(AttendanceModel::label($d['attendance'])) ?></td><td><?= e($d['attendance_note'] ?? '') ?><?= !empty($d['replacement_date']) ? ' (pengganti: ' . e(tgl_pendek($d['replacement_date'])) . ')' : '' ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
