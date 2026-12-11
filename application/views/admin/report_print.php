<?php $inst = setting('institution', 'Universitas Maritim AMNI'); $app = setting('app_name', 'AMNI ClassBook'); ?>
<?= $this->include('layouts/_head') ?>
<style>
  body.report{background:#e9edf3;font-family:Cambria,Georgia,serif;color:#111}
  .sheet{width:210mm;min-height:297mm;margin:12px auto;padding:16mm 15mm;background:#fff;box-shadow:0 2px 14px rgba(0,0,0,.18);box-sizing:border-box}
  .kop{display:flex;align-items:center;gap:14px;border-bottom:3px double #5c0a0a;padding-bottom:10px;margin-bottom:12px}
  .kop h1{margin:0;font-size:17pt;color:#5c0a0a;line-height:1.2}.kop div small{display:block;color:#444;font-size:10pt}
  h2.judul{text-align:center;margin:10px 0 2px;font-size:14pt;text-transform:uppercase;letter-spacing:.5px;color:#5c0a0a}
  .periode{text-align:center;margin:0 0 10px;font-size:11pt}
  .sheet h3{font-size:11.5pt;margin:14px 0 5px;color:#5c0a0a;border-bottom:1px solid #f2b705;padding-bottom:2px}
  .sheet table{width:100%;border-collapse:collapse;font-size:10pt;margin-bottom:6px}
  .sheet th,.sheet td{border:1px solid #888;padding:4px 6px;text-align:left;vertical-align:top}
  .sheet th{background:#e8ecf4;color:#5c0a0a}.sheet td.num,.sheet th.num{text-align:right}
  .kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:8px 0}
  .kpi div{border:1px solid #888;padding:6px 8px}.kpi b{display:block;font-size:15pt;color:#5c0a0a}.kpi span{font-size:9pt;color:#333}
  .note{font-size:9pt;color:#444;margin:4px 0}
  .ttd{display:flex;justify-content:space-between;margin-top:26px;font-size:10.5pt;break-inside:avoid}
  .ttd div{width:46%;text-align:center}.ttd .sp{height:62px}
  .toolbar{position:sticky;top:0;z-index:10;background:#5c0a0a;color:#fff;padding:10px 14px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;font-family:system-ui,sans-serif;font-size:13px}
  .toolbar label{display:flex;flex-direction:column;gap:2px;font-size:12px}.toolbar input{padding:5px 7px;border-radius:5px;border:0;min-width:150px}
  .toolbar button,.toolbar a{background:#f2b705;color:#5c0a0a;border:0;border-radius:6px;padding:8px 14px;font-weight:bold;cursor:pointer;text-decoration:none}
  .toolbar a.sec{background:#fff}
  .pg-break{break-before:page}
  @page{size:A4;margin:12mm}
  @media print{body.report{background:#fff}.sheet{margin:0;box-shadow:none;width:auto;min-height:0;padding:0}.toolbar{display:none!important}.sheet h3{break-after:avoid}.sheet tr{break-inside:avoid}}
</style>
<body class="report">
<form class="toolbar no-print" method="get">
  <?php foreach (['from', 'to', 'sort', 'room_id', 'program_id', 'semester', 'campus', 'lecturer', 'status', 'q'] as $k): $v = in_array($k, ['from', 'to'], true) ? ($k === 'from' ? $from : $to) : ($k === 'sort' ? $sort : ($f[$k] ?? '')); if ($v !== '' && $v !== 0): ?>
    <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>"><?php endif; endforeach; ?>
  <label>Nama penandatangan<input type="text" name="signer" value="<?= e($signer) ?>" maxlength="80" placeholder="Contoh: Dr. ... , M.M."></label>
  <label>Jabatan<input type="text" name="signer_title" value="<?= e($signerTitle) ?>" maxlength="80" placeholder="Contoh: Wakil Rektor II"></label>
  <label>Kota<input type="text" name="place" value="<?= e($place !== '' ? $place : 'Semarang') ?>" maxlength="60"></label>
  <label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="detail" value="1" style="min-width:0" <?= $withDetail ? 'checked' : '' ?>> Sertakan rincian booking</label>
  <button type="submit">Terapkan</button>
  <button type="button" data-print>Cetak / Simpan PDF</button>
  <a class="sec" href="<?= e(url('admin/reports?' . http_build_query(['from' => $from, 'to' => $to]))) ?>">&laquo; Kembali</a>
</form>
<div class="sheet">
  <div class="kop"><?= logo_html(58) ?><div><h1><?= e($inst) ?></h1><small>Sistem Booking Ruang Kelas · <?= e($app) ?></small></div></div>
  <h2 class="judul">Laporan Penggunaan Ruang Kelas</h2>
  <p class="periode">Periode <?= e(tgl_id($from, false)) ?> s.d. <?= e(tgl_id($to, false)) ?><?php if ($filters): ?><br><small>Penyaringan: <?= e(implode(' · ', $filters)) ?></small><?php endif; ?></p>

  <h3>A. Ringkasan</h3>
  <div class="kpi">
    <div><b><?= (int) $sum['total'] ?></b><span>Total booking (<?= (int) $sum['approved'] ?> disetujui)</span></div>
    <div><b><?= e(fmt_hours($sum['hours'])) ?></b><span>Jam pemakaian</span></div>
    <div><b><?= e(fmt_hours($util)) ?>%</b><span>Utilisasi dari <?= e(fmt_hours($avail)) ?> jam tersedia (<?= (int) $roomCount ?> ruang aktif)</span></div>
    <div><b><?= count($sum['top_taruna']) ?> · <?= count($sum['by_lecturer']) ?></b><span>Taruna unik · Dosen</span></div>
  </div>
  <p class="note">Dibatalkan <?= (int) $sum['cancelled'] ?>, ditolak <?= (int) $sum['rejected'] ?>, menunggu <?= (int) $sum['pending'] ?>. Jam pemakaian, utilisasi, dan peringkat dihitung dari booking berstatus Disetujui. Peringkat diurutkan menurut <?= $sort === 'hours' ? 'jam pemakaian' : 'jumlah booking' ?>.</p>

  <h3>B. Kelas (Ruang) Paling Banyak Terpakai</h3>
  <?php if (!$rankRooms): ?><p class="note">Tidak ada data.</p><?php else: ?>
  <table><thead><tr><th style="width:30px">No</th><th>Ruang</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rankRooms as $n => $x): $i++; ?><tr><td><?= $i ?></td><td><?= e($n) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <h3>C. Dosen Paling Sering Menggunakan Kelas</h3>
  <?php if (!$rankLect): ?><p class="note">Tidak ada data.</p><?php else: ?>
  <table><thead><tr><th style="width:30px">No</th><th>Dosen</th><th class="num">Booking</th><th class="num">Jam</th><th class="num">Ruang</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rankLect as $n => $x): $i++; ?><tr><td><?= $i ?></td><td><?= e($n) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td><td class="num"><?= count($x['rooms']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <h3>D. Taruna Paling Aktif Membooking</h3>
  <?php if (!$rankTaruna): ?><p class="note">Tidak ada data.</p><?php else: ?>
  <table><thead><tr><th style="width:30px">No</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th class="num">Booking</th><th class="num">Jam</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rankTaruna as $nim => $t): $i++; ?><tr><td><?= $i ?></td><td><?= e($nim) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['program']) ?></td><td class="num"><?= (int) $t['count'] ?></td><td class="num"><?= e(fmt_hours($t['hours'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <h3>E. Pemakaian per Program Studi, Kampus, dan Semester</h3>
  <?php foreach ([['Program Studi', $sum['by_program']], ['Kampus', $sum['by_campus']], ['Semester', $sum['by_semester']]] as [$lab, $data]): ?>
  <?php if ($data): ?><table><thead><tr><th><?= e($lab) ?></th><th class="num" style="width:90px">Booking</th><th class="num" style="width:90px">Jam</th></tr></thead><tbody>
  <?php foreach ($data as $n => $x): ?><tr><td><?= e($n) ?></td><td class="num"><?= (int) $x['count'] ?></td><td class="num"><?= e(fmt_hours($x['hours'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; endforeach; ?>

  <?php if ($withDetail): ?>
  <h3 class="pg-break">F. Rincian Booking Disetujui<?= count($detailRows) >= 300 ? ' (300 baris pertama)' : '' ?></h3>
  <table><thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>Peminjam</th><th>Mata Kuliah</th><th>Dosen</th></tr></thead><tbody>
  <?php foreach ($detailRows as $r): ?><tr><td><?= e(tgl_pendek($r['booking_date'])) ?></td><td><?= e(hm($r['start_time'])) ?>–<?= e(hm($r['end_time'])) ?></td><td><?= e($r['room_name']) ?></td><td><?= e($r['taruna_name']) ?> (<?= e($r['nim']) ?>)</td><td><?= e($r['course_name'] ?: '-') ?></td><td><?= e($r['lecturer_name'] ?: '-') ?></td></tr><?php endforeach; ?></tbody></table>
  <?php endif; ?>

  <div class="ttd">
    <div><?= e(($place !== '' ? $place : 'Semarang') . ', ' . tgl_id(date('Y-m-d'), false)) ?><br>Mengetahui,<br><?= e($signerTitle !== '' ? $signerTitle : '') ?><div class="sp"></div><strong><u><?= e($signer !== '' ? $signer : '(.................................)') ?></u></strong></div>
    <div><br>Dibuat oleh,<br>Admin <?= e($app) ?><div class="sp"></div><strong><u><?= e($admin['name'] ?? '') ?></u></strong></div>
  </div>
  <p class="note" style="margin-top:14px">Dicetak <?= e(dt_id(now_dt())) ?> dari <?= e($app) ?>.</p>
</div>
<?= $this->include('layouts/_scripts') ?>
</body></html>
