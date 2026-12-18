<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card">
  <div class="card-head">
    <h2><?= e(tgl_id($date)) ?></h2>
    <form method="get" class="flex no-print">
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/schedule.php?date=' . $prev)) ?>">&laquo; Sebelumnya</a>
      <input type="date" name="date" value="<?= e($date) ?>" style="width:auto">
      <button class="btn btn-sm" type="submit">Lihat</button>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/schedule.php?date=' . $next)) ?>">Berikutnya &raquo;</a>
      <?php if (can_do('schedule_edit')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('admin/booking_form.php?date=' . $date)) ?>">+ Booking</a><?php endif; ?>
    </form>
  </div>
    <form method="get" class="flex no-print" role="search" style="margin:10px 0 0">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, NIM, mata kuliah, dosen, ruang, keperluan..." maxlength="100" style="flex:1;min-width:220px" aria-label="Cari jadwal">
      <button class="btn btn-sm" type="submit">Cari</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/schedule.php?date=' . $date)) ?>">Hapus</a><?php endif; ?>
    </form>
  <?= $grid ?>
</div>
<?php if ($found !== null): ?>
<div class="card">
  <h3>Hasil pencarian &ldquo;<?= e($q) ?>&rdquo; · <?= count($found) ?> booking<?= count($found) >= 300 ? ' (menampilkan 300 terbaru)' : '' ?></h3>
  <?php if (!$found): ?><div class="empty">Tidak ada booking yang cocok. Coba kata kunci lain (nama, NIM, mata kuliah, dosen, ruang).</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>Peminjam</th><th>Mata Kuliah</th><th>Dosen</th><th>Keperluan</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($found as $b): ?>
    <tr><td class="nowrap"><a href="<?= e(url('admin/schedule.php?date=' . $b['booking_date'])) ?>"><?= e(tgl_pendek($b['booking_date'])) ?></a></td><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td><td><?= e($b['room_name']) ?></td>
      <td><?= borrower_link($b, 'admin') ?> <small>(<?= e($b['nim']) ?>)</small> <?= wa_booking_admin_button($b) ?></td><td><?= e($b['course_name'] ?: '-') ?><?= combined_badge($b) ?></td><td><?= e($b['lecturer_name'] ?: '-') ?> <?= wa_lecturer_button($b, 'admin') ?></td><td><?= e(str_cut($b['purpose'], 60)) ?></td><td><?= status_badge($b['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php endif; ?>
<div class="card">
  <h3>Daftar booking · <?= e(tgl_id($date, false)) ?></h3>
  <?php if (!$list): ?><div class="empty">Tidak ada booking pada tanggal ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Jam</th><th>Ruang</th><th>Peminjam</th><th>Kampus</th><th>Mata Kuliah</th><th>Dosen</th><th>Keperluan</th><th>Status</th><?php if (can_do('schedule_edit')): ?><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($list as $b): ?>
    <tr><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td><td><?= e($b['room_name']) ?></td>
      <td><?= borrower_link($b, 'admin') ?> <small>(<?= e($b['nim']) ?>)</small> <?= wa_booking_admin_button($b) ?></td><td><?= e($b['campus'] ?: '-') ?></td><td><?= e($b['course_name'] ?: '-') ?><?= combined_badge($b) ?></td><td><?= e($b['lecturer_name'] ?: '-') ?> <?= wa_lecturer_button($b, 'admin') ?></td><td><?= e(str_cut($b['purpose'], 60)) ?></td><td><?= status_badge($b['status']) ?></td>
      <?php if (can_do('schedule_edit')): ?><td><a class="btn btn-outline btn-sm" href="<?= e(url('admin/booking_form.php?id=' . (int) $b['id'])) ?>">Edit</a></td><?php endif; ?></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
