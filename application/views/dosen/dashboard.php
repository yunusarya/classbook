<?= $this->extend('layouts/dosen') ?>
<?= $this->section('content') ?>
<div class="card">
  <h2>Selamat datang, <?= e($me['name']) ?></h2>
  <div class="flex" style="gap:10px;flex-wrap:wrap">
    <span class="badge badge-info">Jadwal mendatang: <?= (int) $nUpcoming ?></span>
    <span class="badge badge-muted">Riwayat mengajar: <?= (int) $nHistory ?></span>
    <?php if (empty($me['whatsapp'])): ?><span class="badge badge-warn">Nomor HP belum diisi &mdash; <a href="<?= e(url('dosen/profile')) ?>">lengkapi di Profil</a> agar taruna dapat menghubungi Anda lewat WhatsApp</span><?php endif; ?>
  </div>
</div>
<div class="card">
  <h3>Jadwal mengajar terdekat</h3>
  <?php if (!$next): ?><div class="empty">Belum ada jadwal mengajar mendatang atas nama Anda.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th><th>Mata Kuliah</th><th>Ketua kelas</th></tr></thead><tbody>
  <?php foreach ($next as $b): ?>
    <tr><td class="nowrap"><?= e(tgl_id($b['booking_date'])) ?></td><td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td><td><?= e($b['room_name']) ?><?= $b['campus'] ? '<br><small>' . e($b['campus']) . '</small>' : '' ?></td>
      <td><?= e($b['course_name'] ?: '-') ?><?= combined_badge($b) ?></td>
      <td><?= borrower_link($b, 'dosen') ?> <small>(<?= e($b['nim']) ?>)</small> <?= wa_dosen_taruna_button($b) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <p><a class="btn btn-outline btn-sm" href="<?= e(url('dosen/teaching')) ?>">Lihat semua jadwal &raquo;</a></p>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
