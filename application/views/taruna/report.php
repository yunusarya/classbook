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
    <div class="form-group"><label for="item_id">Barang yang bermasalah</label>
      <select id="item_id" name="item_id"><option value="0">Lainnya (tulis di bawah)</option>
        <?php foreach ($items as $it): ?><option value="<?= (int) $it['id'] ?>" <?= (int) $f['item_id'] === (int) $it['id'] ? 'selected' : '' ?>><?= e($it['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="item_other">Bila lainnya, sebutkan barangnya</label><input type="text" id="item_other" name="item_other" maxlength="100" value="<?= e($f['other']) ?>" placeholder="Contoh: stop kontak, kabel HDMI"></div>
    <div class="form-group"><label for="note">Catatan kerusakan <span class="req">*</span></label>
      <textarea id="note" name="note" rows="4" maxlength="500" required placeholder="Contoh: Proyektor tidak berfungsi / gambar proyektor tidak jelas / AC tidak dingin"><?= e($f['note']) ?></textarea>
      <div class="hint">Jelaskan kondisinya sesingkat dan sejelas mungkin (5–500 karakter).</div></div>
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
