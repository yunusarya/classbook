<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="flex between mb">
  <div><strong>Dashboard Peminjaman Barang</strong> <span class="muted">Barang yang paling sering dipinjam<?= count($owners) > 1 ? " (PUSTIK dan Rumah Tangga)" : " (Rumah Tangga)" ?>.</span></div>
  <form method="get" class="flex"><label for="range" style="margin:0">Periode</label>
    <select id="range" name="range" style="width:auto" data-autosubmit>
      <?php foreach ([30 => '30 hari terakhir', 90 => '90 hari terakhir', 365 => '1 tahun terakhir', 0 => 'Semua waktu'] as $k => $l): ?><option value="<?= $k ?>" <?= $range === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select><button class="btn btn-outline btn-sm" type="submit">Terapkan</button></form>
</div>
<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Total peminjaman</div><div class="value"><?= $s['total'] ?></div><div class="sub"><?= $s['qty'] ?> unit barang</div></div>
  <div class="stat"><div class="label">Sedang dipinjam</div><div class="value"><?= $s['borrowed'] ?></div><div class="sub"><a href="<?= e(url('admin/loans')) ?>">Lihat data</a></div></div>
  <div class="stat"><div class="label">Menunggu persetujuan</div><div class="value"><?= $s['pending'] ?></div><div class="sub">belum di-ACC</div></div>
  <div class="stat"><div class="label">Rata-rata lama pinjam</div><div class="value"><?= e(fmt_hours($s['avgHours'])) ?></div><div class="sub">jam (yang sudah Clear)</div></div>
</div>
<div class="grid grid-2">
  <div class="card"><h3>Barang paling sering dipinjam</h3><?php if ($s['byItem']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'labels' => array_column($s['byItem'], 'label'), 'datasets' => [['label' => 'Kali dipinjam', 'data' => array_map('intval', array_column($s['byItem'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Peminjaman per bulan</h3><?php if ($s['byMonth']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'line', 'labels' => array_column($s['byMonth'], 'label'), 'datasets' => [['label' => 'Peminjaman', 'data' => array_map('intval', array_column($s['byMonth'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Peminjaman menurut tempat</h3><?php if ($s['byOwner']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => array_map(static function ($r) { return LoanModel::OWNERS[$r['label']] ?? $r['label']; }, $s['byOwner']), 'datasets' => [['label' => 'Peminjaman', 'data' => array_map('intval', array_column($s['byOwner'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Peminjaman menurut program studi</h3><?php if ($s['byProgram']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => array_column($s['byProgram'], 'label'), 'datasets' => [['label' => 'Peminjaman', 'data' => array_map('intval', array_column($s['byProgram'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Peminjam teraktif</h3><?php if ($s['borrowers']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'labels' => array_column($s['borrowers'], 'label'), 'datasets' => [['label' => 'Peminjaman', 'data' => array_map('intval', array_column($s['borrowers'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Belum dikembalikan (terlama)</h3><?php if ($s['lateNow']): ?>
    <div class="table-wrap"><table class="table"><tbody><?php foreach ($s['lateNow'] as $r): ?>
      <tr><td><?= e($r['item_name']) ?></td><td><?= e($r['taruna_name']) ?><br><small><?= e($r['nim']) ?></small></td><td class="nowrap"><?= e(dt_id($r['approved_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><div class="empty">Semua barang sudah kembali.</div><?php endif; ?></div>
</div>
<?= $this->endSection() ?>
