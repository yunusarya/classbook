<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="flex between mb">
  <div><strong>Dashboard Ujian / Sidang</strong> <span class="muted">Ringkasan jadwal ujian PPK.</span></div>
  <form method="get" class="flex"><label for="range" style="margin:0">Periode</label>
    <select id="range" name="range" style="width:auto" data-autosubmit>
      <?php foreach ([30 => '30 hari terakhir', 90 => '90 hari terakhir', 365 => '1 tahun terakhir', 0 => 'Semua waktu'] as $k => $l): ?><option value="<?= $k ?>" <?= $range === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select><button class="btn btn-outline btn-sm" type="submit">Terapkan</button></form>
</div>
<div class="grid grid-4 mb">
  <div class="stat"><div class="label">Total ujian (periode)</div><div class="value"><?= $s['total'] ?></div><div class="sub"><?= $s['done'] ?> selesai · <?= $s['cancelled'] ?> batal</div></div>
  <div class="stat"><div class="label">Ujian hari ini</div><div class="value"><?= $s['today'] ?></div><div class="sub"><a href="<?= e(url('admin/exams?from=' . date('Y-m-d') . '&to=' . date('Y-m-d'))) ?>">Lihat jadwal</a></div></div>
  <div class="stat"><div class="label">7 hari ke depan</div><div class="value"><?= $s['upcoming'] ?></div><div class="sub">berstatus terjadwal</div></div>
  <div class="stat"><div class="label">Jam ruang ujian terpakai</div><div class="value"><?= e(fmt_hours($s['hours'])) ?></div><div class="sub">jam pada periode ini</div></div>
</div>
<div class="grid grid-2">
  <div class="card"><h3>Ujian per bulan</h3><?php if ($s['byMonth']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'line', 'labels' => array_column($s['byMonth'], 'label'), 'datasets' => [['label' => 'Ujian', 'data' => array_map('intval', array_column($s['byMonth'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Pemakaian ruang ujian (jumlah ujian)</h3><?php if ($s['byRoom']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'labels' => array_map(static function ($r) { return ExamModel::ROOMS[(int) $r['label']] ?? $r['label']; }, $s['byRoom']), 'datasets' => [['label' => 'Ujian', 'data' => array_map('intval', array_column($s['byRoom'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Ujian menurut program studi</h3><?php if ($s['byProgram']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'doughnut', 'labels' => array_column($s['byProgram'], 'label'), 'datasets' => [['data' => array_map('intval', array_column($s['byProgram'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Dosen penguji teraktif</h3><?php if ($s['examiners']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'horizontal' => true, 'labels' => array_column($s['examiners'], 'label'), 'datasets' => [['label' => 'Kali menguji', 'data' => array_map('intval', array_column($s['examiners'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Jam mulai ujian</h3><?php if ($s['byHour']): ?>
    <div class="chart-box"><canvas data-chart="<?= chart_attr(['type' => 'bar', 'labels' => array_map(static function ($r) { return sprintf('%02d:00', $r['label']); }, $s['byHour']), 'datasets' => [['label' => 'Ujian', 'data' => array_map('intval', array_column($s['byHour'], 'n'))]]]) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
  <div class="card"><h3>Ujian terdekat</h3><?php if ($s['next']): ?>
    <div class="table-wrap"><table class="table"><tbody><?php foreach ($s['next'] as $x): ?>
      <tr><td class="nowrap"><?= e(tgl_id($x['exam_date'])) ?><br><small><?= e(hm($x['start_time'])) ?>–<?= e(hm($x['end_time'])) ?> · <?= e(ExamModel::ROOMS[(int) $x['room']] ?? '') ?></small></td><td><strong><?= e($x['student_name']) ?></strong><br><small><?= e($x['program_name']) ?></small></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php else: ?><div class="empty">Tidak ada ujian terjadwal.</div><?php endif; ?></div>
</div>
<?= $this->endSection() ?>
