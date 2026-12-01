<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="flex between mb">
  <div><strong>Selamat datang, <?= e($admin['name']) ?>.</strong> <span class="muted">Ringkasan penggunaan ruang kelas.</span></div>
  <form method="get" class="flex">
    <label for="range" style="margin:0">Periode analitik</label>
    <select id="range" name="range" style="width:auto" data-autosubmit>
      <?php foreach ([7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $range === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline btn-sm" type="submit">Terapkan</button>
  </form>
</div>

<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Booking hari ini</div><div class="value"><?= $todayCount ?></div><div class="sub"><?= $upcomingCount ?> booking mendatang</div></div>
  <div class="stat"><div class="label">Laporan kerusakan baru</div><div class="value"><?= (int) $damageNew ?></div><div class="sub"><a href="<?= e(url('admin/damage_reports')) ?>">Lihat laporan</a></div></div>
  <div class="stat"><div class="label">Menunggu persetujuan</div><div class="value"><?= $pendingCount ?></div><div class="sub"><a href="<?= e(url('admin/bookings.php?status=pending')) ?>">Lihat daftar</a></div></div>
  <div class="stat"><div class="label">Utilisasi ruang (<?= $range ?> hari)</div><div class="value"><?= e(fmt_hours($util)) ?>%</div><div class="sub"><?= e(fmt_hours($sum['hours'])) ?> dari <?= e(fmt_hours($avail)) ?> jam tersedia</div></div>
  <div class="stat"><div class="label">Taruna aktif · Ruang aktif</div><div class="value"><?= $tarunaCount ?> · <?= $roomCount ?></div><div class="sub"><?= $sum['approved'] ?> booking disetujui (<?= $range ?> hari)</div></div>
</div>

<div class="grid grid-2">
  <div class="card"><h3>Booking per hari</h3>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'line', 'labels' => $dayLabels, 'datasets' => [['label' => 'Booking', 'data' => array_values($days)]]]) ?>"></canvas></div></div>
  <div class="card"><h3>Jam pemakaian per ruang</h3>
    <?php if ($roomLabels): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'decimals' => true, 'labels' => $roomLabels, 'datasets' => [['label' => 'Jam', 'data' => $roomHours]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data pemakaian pada periode ini.</div><?php endif; ?></div>
  <div class="card"><h3>Pengguna menurut kelas taruna</h3>
    <?php if ($progLabels): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => $progLabels, 'datasets' => [['data' => $progCounts]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Jam tersibuk</h3>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'labels' => $hourLabels, 'datasets' => [['label' => 'Jumlah ruang terpakai', 'data' => $hourVals]]]) ?>"></canvas></div></div>
</div>

<div class="card">
  <div class="card-head"><h3>Peta panas pemakaian (hari × jam)</h3><span class="muted" style="font-size:13px">Semakin gelap = semakin sering dipakai</span></div>
  <div class="table-wrap"><table class="heat">
    <thead><tr><th></th><?php for ($h = $openH; $h < $closeH; $h++): ?><th><?= sprintf('%02d', $h) ?></th><?php endfor; ?></tr></thead>
    <tbody>
    <?php for ($d = 1; $d <= 7; $d++): ?>
      <tr><th class="row"><?= e(hari_id($d)) ?></th>
      <?php for ($h = $openH; $h < $closeH; $h++):
          $v = $sum['heat'][$d][$h];
          $a = $heatMax > 0 ? $v / $heatMax : 0;
          $bg = $v > 0 ? 'rgba(11,37,69,' . round(0.12 + 0.88 * $a, 2) . ')' : '#f1f4f9';
          $fg = ($v > 0 && $a > 0.45) ? '#fff' : '#1b2433'; ?>
        <td style="background:<?= $bg ?>;color:<?= $fg ?>" title="<?= e(hari_id($d)) ?> <?= sprintf('%02d:00', $h) ?> — <?= $v ?> pemakaian"><?= $v > 0 ? $v : '' ?></td>
      <?php endfor; ?></tr>
    <?php endfor; ?>
    </tbody>
  </table></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><h3>Jadwal hari ini · <?= e(tgl_id($today, false)) ?></h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/schedule.php')) ?>">Grid jadwal</a></div>
    <?php if (!$todayList): ?><div class="empty">Tidak ada booking hari ini.</div><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>Jam</th><th>Ruang</th><th>Peminjam</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($todayList as $b): ?>
        <tr><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td><td><?= e($b['room_name']) ?></td>
            <td><?= e($b['taruna_name']) ?><br><small><?= e($b['nim']) ?></small></td><td><?= status_badge($b['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3>Menunggu persetujuan</h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/bookings.php?status=pending')) ?>">Semua</a></div>
    <?php if (!$pendingList): ?><div class="empty">Tidak ada booking yang menunggu persetujuan.</div><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Ruang</th><th>Peminjam</th><th></th></tr></thead><tbody>
      <?php foreach ($pendingList as $b): ?>
        <tr><td class="nowrap"><?= e(tgl_pendek($b['booking_date'])) ?><br><small><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></small></td>
            <td><?= e($b['room_name']) ?></td><td><?= e($b['taruna_name']) ?><br><small><?= e($b['nim']) ?></small></td>
            <td class="actions">
              <form method="post" action="<?= e(url('admin/bookings.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="back" value="admin/index.php"><button class="btn btn-ok btn-sm">Setujui</button></form>
              <form method="post" action="<?= e(url('admin/bookings.php')) ?>" data-confirm="Tolak booking ini?"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="back" value="admin/index.php"><button class="btn btn-danger btn-sm">Tolak</button></form>
            </td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3>Taruna paling aktif (<?= $range ?> hari)</h3><a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports.php')) ?>">Laporan lengkap</a></div>
  <?php $top = array_slice($sum['top_taruna'], 0, 5, true); if (!$top): ?><div class="empty">Belum ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>NIM</th><th>Nama</th><th>Kelas</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
    <?php foreach ($top as $nim => $t): ?>
      <tr><td><?= e($nim) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['program']) ?></td><td class="num"><?= $t['count'] ?></td><td class="num"><?= e(fmt_hours($t['hours'])) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
