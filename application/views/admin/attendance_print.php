<?php $inst = setting('institution', 'Universitas Maritim AMNI'); $app = setting('app_name', 'AMNI ClassBook'); $label = bulan_id((int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4); ?>
<?= $this->include('layouts/_head') ?>
<style>
  body.report{background:#e9edf3;font-family:Cambria,Georgia,serif;color:#111}
  .sheet{width:210mm;min-height:297mm;margin:12px auto;padding:16mm 15mm;background:#fff;box-shadow:0 2px 14px rgba(0,0,0,.18);box-sizing:border-box}
  .kop{display:flex;align-items:center;gap:14px;border-bottom:3px double #0b2545;padding-bottom:10px;margin-bottom:12px}
  .kop h1{margin:0;font-size:17pt;color:#0b2545;line-height:1.2}.kop div small{display:block;color:#444;font-size:10pt}
  h2.judul{text-align:center;margin:10px 0 2px;font-size:14pt;text-transform:uppercase;letter-spacing:.5px;color:#0b2545}
  .periode{text-align:center;margin:0 0 10px;font-size:11pt}
  .sheet h3{font-size:11.5pt;margin:14px 0 5px;color:#0b2545;border-bottom:1px solid #c9a227;padding-bottom:2px}
  .sheet table{width:100%;border-collapse:collapse;font-size:10pt;margin-bottom:6px}
  .sheet th,.sheet td{border:1px solid #888;padding:4px 6px;text-align:left;vertical-align:top}
  .sheet th{background:#e8ecf4;color:#0b2545}.sheet td.num,.sheet th.num{text-align:right}
  .kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:8px 0}
  .kpi div{border:1px solid #888;padding:6px 8px}.kpi b{display:block;font-size:15pt;color:#0b2545}.kpi span{font-size:9pt;color:#333}
  .note{font-size:9pt;color:#444;margin:4px 0}
  .ttd{display:flex;justify-content:space-between;margin-top:26px;font-size:10.5pt;break-inside:avoid}
  .ttd div{width:46%;text-align:center}.ttd .sp{height:62px}
  .toolbar{position:sticky;top:0;z-index:10;background:#0b2545;color:#fff;padding:10px 14px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;font-family:system-ui,sans-serif;font-size:13px}
  .toolbar label{display:flex;flex-direction:column;gap:2px;font-size:12px}.toolbar input{padding:5px 7px;border-radius:5px;border:0;min-width:150px}
  .toolbar button,.toolbar a{background:#c9a227;color:#0b2545;border:0;border-radius:6px;padding:8px 14px;font-weight:bold;cursor:pointer;text-decoration:none}
  .toolbar a.sec{background:#fff}
  .pg-break{break-before:page}
  @page{size:A4;margin:12mm}
  @media print{body.report{background:#fff}.sheet{margin:0;box-shadow:none;width:auto;min-height:0;padding:0}.toolbar{display:none!important}.sheet h3{break-after:avoid}.sheet tr{break-inside:avoid}}
</style>
<body class="report">
<form class="toolbar no-print" method="get">
  <input type="hidden" name="month" value="<?= e($month) ?>">
  <label>Nama penandatangan<input type="text" name="signer" value="<?= e($signer) ?>" maxlength="80"></label>
  <label>Jabatan<input type="text" name="signer_title" value="<?= e($signerTitle) ?>" maxlength="80" placeholder="Contoh: Kepala HRD / Wakil Rektor I"></label>
  <label>Kota<input type="text" name="place" value="<?= e($place !== '' ? $place : 'Semarang') ?>" maxlength="60"></label>
  <button type="submit">Terapkan</button><button type="button" data-print>Cetak / Simpan PDF</button>
  <a class="sec" href="<?= e(url('admin/attendance_recap?month=' . $month)) ?>">&laquo; Kembali</a>
</form>
<div class="sheet">
  <div class="kop"><?= logo_html(58) ?><div><h1><?= e($inst) ?></h1><small>Sistem Booking Ruang Kelas · <?= e($app) ?></small></div></div>
  <h2 class="judul">Rekap Kehadiran Dosen</h2>
  <p class="periode">Bulan <?= e($label) ?></p>
  <?php if (!$rows): ?><p class="note">Tidak ada jadwal berdosen pada bulan ini.</p><?php else: ?>
  <table><thead><tr><th style="width:28px">No</th><th>Dosen</th><th class="num">Jadwal</th><th class="num">Hadir</th><th class="num">Tidak hadir</th><th class="num">Diganti</th><th class="num">Belum dicek</th><th class="num">Hari masuk</th><th class="num">Jam hadir</th><th class="num">%</th></tr></thead><tbody>
  <?php $i = 0; foreach ($rows as $r): $i++; $chk = (int) $r['hadir'] + (int) $r['tidak'] + (int) $r['diganti']; ?>
    <tr><td><?= $i ?></td><td><?= e($r['name']) ?></td><td class="num"><?= (int) $r['sessions'] ?></td><td class="num"><?= (int) $r['hadir'] ?></td><td class="num"><?= (int) $r['tidak'] ?></td><td class="num"><?= (int) $r['diganti'] ?></td><td class="num"><?= (int) $r['belum'] ?></td><td class="num"><?= (int) $r['hari_hadir'] ?></td><td class="num"><?= e(fmt_hours((float) $r['jam_hadir'])) ?></td><td class="num"><?= $chk ? round($r['hadir'] / $chk * 100) : '-' ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <p class="note">Jadwal = sesi booking disetujui yang memuat nama dosen. Hadir/Tidak hadir berdasarkan pengecekan admin; sesi yang belum dicek tidak dihitung hadir. Kehadiran (%) = Hadir / (Hadir + Tidak hadir + Diganti hari lain). Laporan kehadiran diisi oleh taruna pemesan dan dapat dikoreksi admin.</p><?php endif; ?>
  <div class="ttd">
    <div><?= e(($place !== '' ? $place : 'Semarang') . ', ' . tgl_id(date('Y-m-d'), false)) ?><br>Mengetahui,<br><?= e($signerTitle) ?><div class="sp"></div><strong><u><?= e($signer !== '' ? $signer : '(.................................)') ?></u></strong></div>
    <div><br>Dibuat oleh,<br>Admin <?= e($app) ?><div class="sp"></div><strong><u><?= e($admin['name'] ?? '') ?></u></strong></div>
  </div>
  <p class="note" style="margin-top:14px">Dicetak <?= e(dt_id(now_dt())) ?> dari <?= e($app) ?>.</p>
</div>
<?= $this->include('layouts/_scripts') ?>
</body></html>
