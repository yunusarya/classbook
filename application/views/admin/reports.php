<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get">
  <div class="filters">
    <div class="form-group"><label>Dari tanggal</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label>Sampai tanggal</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="form-group"><label>Ruang</label><select name="room_id"><option value="">Semua</option>
      <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $f['room_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Program studi</label><select name="program_id"><option value="">Semua</option>
      <?php foreach ($programs as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $f['program_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Semester</label><select name="semester"><option value="">Semua</option>
      <?php foreach (semester_options() as $s): ?><option value="<?= $s ?>" <?= $f['semester'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Kampus</label><select name="campus"><option value="">Semua</option>
      <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $f['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="">Semua</option>
      <?php foreach (['approved', 'pending', 'rejected', 'cancelled', 'selesai'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Dosen</label><div class="picker" data-suggest data-url="<?= e(url('admin/lookup/lecturers')) ?>"><input type="search" name="lecturer" value="<?= e($f['lecturer']) ?>" maxlength="60" placeholder="Ketik nama dosen" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"><ul class="picker-list" role="listbox" hidden></ul></div></div>
    <div class="form-group"><label>Urutan peringkat</label><select name="sort"><option value="count" <?= $sort === 'count' ? 'selected' : '' ?>>Jumlah booking</option><option value="hours" <?= $sort === 'hours' ? 'selected' : '' ?>>Jam pemakaian</option></select></div>
    <div class="form-group"><label>Cari NIM / nama</label><input type="search" name="q" value="<?= e($f['q']) ?>"></div>
    <div class="form-group"><button class="btn" type="submit">Tampilkan</button></div>
  </div>
  <div class="flex mt">
    <span class="muted">Pintasan:</span>
    <?php foreach (['week' => 'Minggu ini', 'month' => 'Bulan ini', 'lastmonth' => 'Bulan lalu', 'year' => 'Tahun ini'] as $k => $l): ?>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports.php?preset=' . $k)) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
    <span style="flex:1"></span>
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports.php' . qs(['export' => 'csv'], ['page', 'preset']) . '&from=' . $from . '&to=' . $to)) ?>">Ekspor CSV</a>
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports.php' . qs(['export' => 'rank'], ['page', 'preset']) . '&from=' . $from . '&to=' . $to)) ?>">Ekspor Peringkat</a>
    <a class="btn btn-gold btn-sm" target="_blank" rel="noopener" href="<?= e(url('admin/reports/print?' . http_build_query(['from' => $from, 'to' => $to, 'sort' => $sort] + array_filter($f, static fn ($v) => $v !== '' && $v !== 0)))) ?>">Cetak Laporan Manajemen</a>
    <button class="btn btn-outline btn-sm" type="button" data-print>Cetak halaman ini</button>
  </div>
</form>

<div class="print-only mb">
  <h2 style="margin:0"><?= e(setting('app_name', 'AMNI ClassBook')) ?> — Laporan Penggunaan Ruang Kelas</h2>
  <div><?= e(setting('institution', '')) ?> · Periode <?= e(tgl_id($from, false)) ?> s.d. <?= e(tgl_id($to, false)) ?></div>
</div>

<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Total booking</div><div class="value"><?= $sum['total'] ?></div><div class="sub"><?= $sum['approved'] ?> disetujui · <?= $sum['pending'] ?> menunggu</div></div>
  <div class="stat"><div class="label">Dibatalkan / ditolak</div><div class="value"><?= $sum['cancelled'] + $sum['rejected'] ?></div><div class="sub"><?= $sum['cancelled'] ?> batal · <?= $sum['rejected'] ?> ditolak</div></div>
  <div class="stat"><div class="label">Jam pemakaian (disetujui)</div><div class="value"><?= e(fmt_hours($sum['hours'])) ?></div><div class="sub">Utilisasi <?= e(fmt_hours($util)) ?>% dari <?= e(fmt_hours($avail)) ?> jam</div></div>
  <div class="stat"><div class="label">Taruna unik · Peserta</div><div class="value"><?= count($sum['top_taruna']) ?> · <?= $sum['participants'] ?></div><div class="sub">berdasarkan booking disetujui</div></div>
</div>
<p class="hint">Jam pemakaian, utilisasi, dan agregasi di bawah dihitung dari booking berstatus <strong>Disetujui</strong>.</p>

<div class="grid grid-2">
  <div class="card"><h3>Pemakaian per ruang</h3>
    <?php if (!$sum['by_room']): ?><div class="empty">Tidak ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Ruang</th><th class="num">Booking</th><th class="num">Jam</th><th style="width:30%"></th></tr></thead><tbody>
      <?php foreach ($sum['by_room'] as $name => $x): ?>
      <tr><td><?= e($name) ?></td><td class="num"><?= $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td>
        <td><div class="bar"><i style="width:<?= $maxRoomHours > 0 ? round($x['hours'] / $maxRoomHours * 100) : 0 ?>%"></i></div></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
  <div class="card"><h3>Pemakaian per kelas taruna</h3>
    <?php if (!$sum['by_program']): ?><div class="empty">Tidak ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Program Studi</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
      <?php foreach ($sum['by_program'] as $name => $x): ?><tr><td><?= e($name) ?></td><td class="num"><?= $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <h3 class="mt">Per kampus</h3>
    <?php if (!$sum['by_campus']): ?><div class="empty">Tidak ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Kampus</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
      <?php foreach ($sum['by_campus'] as $name => $x): ?><tr><td><?= e($name) ?></td><td class="num"><?= $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <h3 class="mt">Per semester</h3>
    <?php if (!$sum['by_semester']): ?><div class="empty">Tidak ada data.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Semester</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
      <?php foreach ($sum['by_semester'] as $name => $x): ?><tr><td><?= e($name) ?></td><td class="num"><?= $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div>
</div>

<div class="card"><h3>Peringkat dosen pengguna kelas</h3>
  <?php if (!$rankLect): ?><div class="empty">Tidak ada data.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Dosen</th><th class="num">Booking</th><th class="num">Jam</th><th class="num">Ruang</th><th>Mata kuliah</th></tr></thead><tbody>
    <?php $i = 0; foreach ($rankLect as $name => $x): $i++; ?><tr><td><?= $i ?></td><td><?= e($name) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td><td class="num"><?= count($x['rooms']) ?></td><td><small><?= e(str_cut(implode('; ', array_keys($x['courses'])), 70)) ?></small></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="hint">Menampilkan 20 teratas; seluruhnya ada pada Ekspor Peringkat.</p><?php endif; ?></div>

<div class="card"><h3>Peringkat taruna paling aktif membooking</h3>
  <?php if (!$rankTaruna): ?><div class="empty">Tidak ada data.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
    <?php $i = 0; foreach ($rankTaruna as $nim => $t): $i++; ?><tr><td><?= $i ?></td><td><?= e($nim) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['program']) ?></td><td class="num"><?= $t['count'] ?></td><td class="num"><?= e(fmt_hours($t['hours'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>

<div class="card"><h3>Rincian booking (<?= count($rows) ?>)</h3>
  <?php if (!$detail): ?><div class="empty">Tidak ada booking pada periode dan filter ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>NIM</th><th>Nama</th><th>Prodi</th><th>Kelas</th><th>Smt</th><th>Kampus</th><th>Mata Kuliah</th><th>Dosen</th><th>Keperluan</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($detail as $r): ?><tr><td><?= e($r['code']) ?></td><td class="nowrap"><?= e(tgl_pendek($r['booking_date'])) ?></td><td class="nowrap"><?= e(hm($r['start_time'])) ?>–<?= e(hm($r['end_time'])) ?></td>
      <td><?= e($r['room_name']) ?></td><td><?= e($r['nim']) ?></td><td><?= e($r['taruna_name']) ?> <?= wa_booking_admin_button($r) ?></td><td><?= e($r['program_name'] ?: '-') ?></td><td><?= e($r['class_group'] ?? '') ?: '-' ?></td><td><?= (int) $r['semester'] ?></td>
      <td><?= e($r['campus'] ?: '-') ?></td><td><?= e($r['course_name'] ?: '-') ?></td><td><?= e($r['lecturer_name'] ?: '-') ?></td><td><?= e(str_cut($r['purpose'], 45)) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?= pager_html($detailPg) ?>
  <p class="hint">Tabel menampilkan 50 baris per halaman. Gunakan <strong>Ekspor CSV</strong> untuk seluruh data beserta field identitas tambahan.</p>
  <?php endif; ?></div>
<?= $this->endSection() ?>
