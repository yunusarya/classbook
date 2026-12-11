<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div style="max-width:760px;margin:0 auto">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <?php if ($b): ?>
  <form class="card" method="post" action="<?= e(url('taruna/report')) ?>">
    <?= csrf_field() ?><input type="hidden" name="code" value="<?= e($b['code']) ?>">
    <h2>Laporkan kerusakan / keluhan</h2>
    <div class="summary-box"><dl class="kv">
      <dt>Ruang</dt><dd><?= e($b['room_name']) ?></dd>
      <dt>Booking</dt><dd><?= e($b['code']) ?> &middot; <?= e(tgl_id($b['booking_date'])) ?> &middot; <?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></dd>
    </dl></div>
    <div class="form-group"><label>Centang masalah yang ditemukan <span class="req">*</span></label>
      <div class="hint" style="margin-bottom:6px">Boleh memilih lebih dari satu. Tidak perlu menulis.</div>
      <div class="check-grid">
      <?php foreach ($choices as $k => $c): ?>
        <label class="check check-card"><input type="checkbox" name="issue[]" value="<?= (int) $k ?>" <?= in_array($k, $picked, true) ? 'checked' : '' ?>> <span><?= e($c) ?></span></label>
      <?php endforeach; ?>
      </div></div>
    <div class="flex"><button class="btn btn-gold" type="submit">Kirim Laporan</button><a class="btn btn-outline" href="<?= e(url('taruna/my')) ?>">Batal</a></div>
  </form>
  <?php else: ?>
  <div class="card"><h2>Laporan Kerusakan</h2>
    <p>Untuk melapor, buka <a href="<?= e(url('taruna/my')) ?>"><strong>Booking Saya</strong></a> lalu tekan tombol <strong>Lapor Kerusakan</strong> pada booking yang baru Anda pakai.</p></div>
  <?php endif; ?>

  <div class="card"><h2>Laporan saya</h2>
    <?php if (!$mine): ?><div class="empty">Belum ada laporan.</div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Ruang</th><th>Barang</th><th>Catatan</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($mine as $m): ?><tr><td class="nowrap"><?= e(dt_id($m['created_at'])) ?></td><td><?= e($m['room_name']) ?></td><td><?= e($m['item_label']) ?></td>
      <td><?= e($m['note']) ?><?= $m['admin_note'] ? '<br><small>Tanggapan admin: ' . e($m['admin_note']) . '</small>' : '' ?></td>
      <td><span class="badge badge-<?= $m['status'] === 'selesai' ? 'ok' : ($m['status'] === 'diproses' ? 'warn' : 'muted') ?>"><?= e(DamageReportModel::STATUSES[$m['status']] ?? $m['status']) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
