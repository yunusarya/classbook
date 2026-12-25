<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="flex between mb">
  <div><strong>Dashboard Laporan Kerusakan</strong> <span class="muted">Kerusakan/keluhan yang paling sering dilaporkan (berdasarkan ceklist).</span></div>
  <form method="get" class="flex"><label for="range" style="margin:0">Periode</label>
    <select id="range" name="range" style="width:auto" data-autosubmit>
      <?php foreach ([30 => '30 hari terakhir', 90 => '90 hari terakhir', 365 => '1 tahun terakhir', 0 => 'Semua waktu'] as $k => $l): ?><option value="<?= $k ?>" <?= $range === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select><button class="btn btn-outline btn-sm" type="submit">Terapkan</button></form>
</div>
<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Total laporan</div><div class="value"><?= $s['total'] ?></div><div class="sub">pada periode ini</div></div>
  <div class="stat"><div class="label">Belum selesai</div><div class="value"><?= $s['open'] ?></div><div class="sub"><a href="<?= e(url('admin/damage_reports')) ?>">Lihat laporan</a></div></div>
  <div class="stat"><div class="label">Selesai</div><div class="value"><?= $s['done'] ?></div><div class="sub">ditangani Rumah Tangga</div></div>
  <div class="stat"><div class="label">Rata-rata waktu selesai</div><div class="value"><?= e(fmt_hours($s['avgHours'])) ?></div><div class="sub">jam sejak dilaporkan</div></div>
</div>
<div class="grid grid-2">
  <div class="card"><h3>Jenis kerusakan tertinggi (ceklist)</h3><?php if ($s['byItem']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'labels' => array_column($s['byItem'], 'label'), 'datasets' => [['label' => 'Laporan', 'data' => array_map('intval', array_column($s['byItem'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Ruang paling sering dilaporkan</h3><?php if ($s['byRoom']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'labels' => array_column($s['byRoom'], 'label'), 'datasets' => [['label' => 'Laporan', 'data' => array_map('intval', array_column($s['byRoom'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Laporan per bulan</h3><?php if ($s['byMonth']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'line', 'labels' => array_column($s['byMonth'], 'label'), 'datasets' => [['label' => 'Laporan', 'data' => array_map('intval', array_column($s['byMonth'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Status laporan</h3><?php if ($s['byStatus']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => array_map(static function ($r) { return DamageReportModel::STATUSES[$r['label']] ?? $r['label']; }, $s['byStatus']), 'datasets' => [['label' => 'Laporan', 'data' => array_map('intval', array_column($s['byStatus'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Sumber laporan</h3><?php if ($s['bySource']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => array_column($s['bySource'], 'label'), 'datasets' => [['label' => 'Laporan', 'data' => array_map('intval', array_column($s['bySource'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Kombinasi ruang dan kerusakan tertinggi</h3><?php if ($s['roomItem']): ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Ruang</th><th>Masalah</th><th>Kali</th></tr></thead><tbody><?php foreach ($s['roomItem'] as $r): ?>
      <tr><td><?= e($r['room']) ?></td><td><?= e($r['item']) ?></td><td><strong><?= (int) $r['n'] ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
</div>
<?= $this->endSection() ?>
