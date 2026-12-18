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
  <div class="stat"><div class="label">Laporan kerusakan baru</div><div class="value"><?= (int) $damageNew ?></div><div class="sub"><?php if (can_do('damage_view')): ?><a href="<?= e(url('admin/damage_reports')) ?>">Lihat laporan</a><?php endif; ?></div></div>
  <div class="stat"><div class="label">Menunggu persetujuan</div><div class="value"><?= $pendingCount ?></div><div class="sub"><?php if (can_do('booking_view')): ?><a href="<?= e(url('admin/bookings.php?status=pending')) ?>">Lihat daftar</a><?php endif; ?></div></div>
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
          $bg = $v > 0 ? 'rgba(71,47,52,' . round(0.12 + 0.88 * $a, 2) . ')' : '#f1f4f9';
          $fg = ($v > 0 && $a > 0.45) ? '#fff' : '#2a1a1d'; ?>
        <td style="background:<?= $bg ?>;color:<?= $fg ?>" title="<?= e(hari_id($d)) ?> <?= sprintf('%02d:00', $h) ?> — <?= $v ?> pemakaian"><?= $v > 0 ? $v : '' ?></td>
      <?php endfor; ?></tr>
    <?php endfor; ?>
    </tbody>
  </table></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-head"><h3>Jadwal hari ini · <?= e(tgl_id($today, false)) ?></h3><?php if (can_do('schedule_view')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/schedule.php')) ?>">Grid jadwal</a><?php endif; ?></div>
    <?php if (!$todayList): ?><div class="empty">Tidak ada booking hari ini.</div><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>Jam</th><th>Ruang</th><th>Peminjam</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($todayList as $b): ?>
        <tr><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td><td><?= e($b['room_name']) ?></td>
            <td><?= borrower_link($b, 'admin') ?> <?= wa_booking_admin_button($b) ?><br><small><?= e($b['nim']) ?></small></td><td><?= status_badge($b['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3>Menunggu persetujuan</h3><?php if (can_do('booking_view')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/bookings.php?status=pending')) ?>">Semua</a><?php endif; ?></div>
    <?php if (!$pendingList): ?><div class="empty">Tidak ada booking yang menunggu persetujuan.</div><?php else: ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Ruang</th><th>Peminjam</th><th></th></tr></thead><tbody>
      <?php foreach ($pendingList as $b): ?>
        <tr><td class="nowrap"><?= e(tgl_pendek($b['booking_date'])) ?><br><small><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></small></td>
            <td><?= e($b['room_name']) ?></td><td><?= borrower_link($b, 'admin') ?> <?= wa_booking_admin_button($b) ?><br><small><?= e($b['nim']) ?></small></td>
            <td class="actions">
              <form method="post" action="<?= e(url('admin/bookings.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="back" value="admin/index.php"><button class="btn btn-ok btn-sm">Setujui</button></form>
              <form method="post" action="<?= e(url('admin/bookings.php')) ?>" data-confirm="Tolak booking ini?"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="back" value="admin/index.php"><button class="btn btn-danger btn-sm">Tolak</button></form>
            </td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
</div>

<div class="flex between mb">
  <h3 style="margin:0">Peringkat penggunaan (<?= $range ?> hari terakhir)</h3>
  <div class="flex"><span class="muted">Urutkan:</span>
    <a class="btn btn-sm <?= $sort === 'count' ? '' : 'btn-outline' ?>" href="<?= e(url('admin/dashboard?range=' . $range . '&sort=count')) ?>">Jumlah booking</a>
    <a class="btn btn-sm <?= $sort === 'hours' ? '' : 'btn-outline' ?>" href="<?= e(url('admin/dashboard?range=' . $range . '&sort=hours')) ?>">Jam pemakaian</a>
    <?php if (can_do('report_view')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports?preset=month')) ?>">Laporan lengkap</a><?php endif; ?></div>
</div>
<div class="grid grid-2">
  <div class="card"><h3>Kelas (ruang) paling banyak terpakai</h3>
    <?php if (!$rankRooms): ?><div class="empty">Belum ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Ruang</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
    <?php $i = 0; foreach ($rankRooms as $name => $x): $i++; ?><tr><td><?= $i ?></td><td><?= e($name) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div>
  <div class="card"><h3>Dosen paling sering menggunakan kelas</h3>
    <?php if (!$rankLect): ?><div class="empty">Belum ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Dosen</th><th class="num">Booking</th><th class="num">Jam</th><th class="num">Ruang</th></tr></thead><tbody>
    <?php $i = 0; foreach ($rankLect as $name => $x): $i++; ?><tr><td><?= $i ?></td><td><?= e($name) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td><td class="num"><?= count($x['rooms']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div>
</div>
<div class="card">
  <div class="card-head"><h3>Taruna paling aktif membooking</h3></div>
  <?php if (!$rankTaruna): ?><div class="empty">Belum ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
    <?php $i = 0; foreach ($rankTaruna as $nim => $t): $i++; ?>
      <tr><td><?= $i ?></td><td><?= e($nim) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['program']) ?></td><td class="num"><?= $t['count'] ?></td><td class="num"><?= e(fmt_hours($t['hours'])) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<p class="hint">Peringkat dihitung dari booking berstatus Disetujui pada periode terpilih.</p>
<?= $this->endSection() ?>
