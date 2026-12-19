<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<?php if ($announcement !== ''): ?>
  <div class="alert alert-info"><strong>Pengumuman:</strong> <?= e($announcement) ?></div>
<?php endif; ?>

<?php $__run = (new LoanModel())->forTaruna((int) CbAuth::taruna()['id'], true); if ($__run): ?>
  <div class="alert alert-info"><strong>Peminjaman barang berjalan:</strong> <?= count($__run) ?> pinjaman (<?= e(implode(', ', array_map(static function ($r) { return $r['item_name'] . ' - ' . LoanModel::STATUSES[$r['status']]; }, array_slice($__run, 0, 3)))) ?>). <a href="<?= e(url('taruna/loan')) ?>">Lihat riwayat &raquo;</a></div>
<?php endif; ?>

<form class="searchbar" method="get" action="<?= e(url('taruna/index.php')) ?>">
  <h2>Cari ruang kelas yang tersedia</h2>
  <input type="hidden" name="search" value="1">
  <div class="filters">
    <div class="form-group"><label for="campus">Kampus</label>
      <select id="campus" name="campus" required><option value="">— Pilih —</option>
      <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $campus === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="date">Tanggal</label>
      <input type="date" id="date" name="date" value="<?= e($date) ?>" min="<?= e(date('Y-m-d')) ?>" max="<?= e($maxDate) ?>" required></div>
    <div class="form-group"><label for="start">Jam mulai</label><?= time_select('start', $start, 'start', 'start') ?></div>
    <div class="form-group"><label for="end">Jam selesai</label><?= time_select('end', $end, 'end', 'end') ?></div>
    <div class="form-group"><label for="participants">Jumlah peserta</label>
      <input type="number" id="participants" name="participants" min="0" max="500" value="<?= $participants > 0 ? $participants : '' ?>" placeholder="Opsional"></div>
    <div class="form-group"><button class="btn btn-gold btn-block" type="submit">Cari Ruang</button></div>
  </div>
  <div class="hint" style="color:#c3cfe6;margin-top:10px">
    Jam operasional <?= e(hm((string) setting('open_time', '07:00'))) ?>–<?= e(hm((string) setting('close_time', '21:00'))) ?>
    · maksimal <?= $maxH ?> jam per booking · maksimal <?= (int) setting('max_active_bookings', 3) ?> booking aktif
  </div>
</form>

<?php if ($searched): ?>
  <?php if ($searchErrors): ?>
    <?php foreach ($searchErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <?php else: ?>
    <?php
      $free = array_filter($results, function ($r) { return !$r['conflict'] && !$r['too_small']; });
    ?>
    <div class="card-head">
      <h2><?= e($campus) ?> · <?= e(tgl_id($date)) ?> · <?= e($start) ?>–<?= e($end) ?></h2>
      <span class="badge badge-<?= count($free) ? 'ok' : 'bad' ?>"><?= count($free) ?> dari <?= count($results) ?> ruang tersedia</span>
    </div>
    <?php if (!$results): ?>
      <div class="empty">Belum ada ruang kelas aktif di <?= e($campus) ?>.</div>
    <?php else: ?>
      <div class="room-grid">
        <?php foreach ($results as $r):
            $isFree = !$r['conflict'] && !$r['too_small'];
            $meta = [];
            if ($r['floor'] !== null) { $meta[] = 'Lantai ' . (int) $r['floor']; }
            if ((int) $r['capacity'] > 0) { $meta[] = 'Kapasitas ' . (int) $r['capacity'] . ' orang'; }
            if ($r['facilities']) { $meta[] = $r['facilities']; }
        ?>
          <div class="room-card <?= $isFree ? 'is-free' : 'is-busy' ?>">
            <div class="room-head">
              <h3 class="room-name"><?= e($r['name']) ?></h3>
              <?php if ($isFree): ?><span class="badge badge-ok">Tersedia</span>
              <?php elseif ($r['too_small']): ?><span class="badge badge-warn">Kapasitas kurang</span>
              <?php else: ?><span class="badge badge-muted">Terpakai</span><?php endif; ?>
            </div>
            <div class="room-meta"><?= $meta ? e(implode(' · ', $meta)) : '&nbsp;' ?></div>
            <div class="room-busy">
              <?php if ($r['day_busy']): ?>Terisi hari itu:
                <ul class="busy-list">
                <?php foreach ($r['day_busy'] as $b): ?>
                  <li><strong><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></strong><?= $b['campus'] ? ' <span class="chip">' . e($b['campus']) . '</span>' : '' ?> · <?= e($b['taruna_name']) ?>
                    <small>(<?= e($b['program_name'] ?: '-') ?> Smt <?= (int) $b['semester'] ?>)</small> <?= wa_peer_button($me, $b + ['room_name' => $r['name']]) ?><br>
                    <span class="busy-purpose"><?= e(str_cut(trim(($b['course_name'] ? $b['course_name'] . ($b['lecturer_name'] ? ' — ' . $b['lecturer_name'] : '') . ' · ' : '') . $b['purpose']), 90)) ?></span><?= $b['status'] === 'pending' ? ' <span class="badge badge-warn">Menunggu</span>' : '' ?></li>
                <?php endforeach; ?>
                </ul>
              <?php else: ?>Kosong sepanjang hari<?php endif; ?>
            </div>
            <?php if ($isFree): ?>
              <a class="btn btn-primary" href="<?= e(url('taruna/book.php') . '?' . http_build_query(['room' => $r['id'], 'campus' => $campus, 'date' => $date, 'start' => $start, 'end' => $end, 'participants' => $participants ?: ''])) ?>">Pesan Ruang Ini</a>
            <?php else: ?>
              <span class="btn disabled">Tidak tersedia</span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

<div class="card mt">
  <div class="card-head"><h2>Booking mendatang saya</h2><a class="btn btn-outline btn-sm" href="<?= e(url('taruna/my.php')) ?>">Lihat semua</a></div>
  <?php if (!$upcoming): ?>
    <div class="empty">Belum ada booking mendatang. Gunakan form pencarian di atas untuk memesan ruang.</div>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Kode</th><th>Ruang</th><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($upcoming as $b): ?>
        <tr>
          <td><a href="<?= e(url('taruna/ticket/' . $b['code'])) ?>"><strong><?= e($b['code']) ?></strong></a></td>
          <td><?= e($b['room_name']) ?></td>
          <td><?= e(tgl_id($b['booking_date'])) ?></td>
          <td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td>
          <td><?= status_badge($b['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
