<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= (int) $examId ?>">
  <div class="card-head"><h2>Lapor Kerusakan Ruang Ujian</h2><a class="btn btn-outline btn-sm" href="<?= e(url('admin/exams')) ?>">&laquo; Jadwal Ujian</a></div>
  <p class="hint">Laporan dikirim ke bagian Rumah Tangga dan tampil di menu Laporan Kerusakan.</p>
  <div class="form-group"><label>Ruang Ujian</label><div class="pills">
    <?php foreach (ExamModel::ROOMS as $k => $l): ?><label><input type="radio" name="room" value="<?= $k ?>" <?= (int) $room === $k ? 'checked' : '' ?> required><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
  <div class="form-group"><label>Centang masalah yang ditemukan</label>
    <div class="check-grid"><?php foreach ($choices as $k => $c): ?>
      <label class="check check-card"><input type="checkbox" name="issue[]" value="<?= (int) $k ?>" <?= in_array($k, $picked, true) ? 'checked' : '' ?>> <span><?= e($c) ?></span></label>
    <?php endforeach; ?></div></div>
  <div class="form-group"><label for="extra">Keterangan lain (opsional)</label><input type="text" id="extra" name="extra" maxlength="100" placeholder="Contoh: lampu ruang ujian mati"></div>
  <button class="btn btn-gold" type="submit">Kirim ke Rumah Tangga</button>
</form>
<div class="card"><h3>Laporan ruang ujian terakhir</h3>
<?php if (!$mine): ?><div class="empty">Belum ada laporan.</div><?php else: ?>
<div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Ruang</th><th>Masalah</th><th>Status</th><th>Tanggapan Rumah Tangga</th></tr></thead><tbody>
<?php foreach ($mine as $m): ?><tr><td class="nowrap"><?= e(dt_id($m['created_at'])) ?></td><td><?= e(ExamModel::ROOMS[(int) $m['exam_room']] ?? '-') ?></td><td><?= e($m['item_label']) ?></td>
  <td><span class="badge badge-<?= $m['status'] === 'selesai' ? 'ok' : ($m['status'] === 'diproses' ? 'warn' : 'muted') ?>"><?= e(DamageReportModel::STATUSES[$m['status']] ?? $m['status']) ?></span></td><td><?= e($m['admin_note'] ?: '-') ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?= $this->endSection() ?>
