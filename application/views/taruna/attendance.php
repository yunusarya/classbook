<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div class="card">
  <h2>Laporan Kehadiran Dosen</h2>
  <p>Setelah kelas dimulai, mohon laporkan apakah dosen <strong>masuk</strong>, <strong>tidak masuk</strong>, atau <strong>diganti hari lain</strong>. Laporan ini dipakai kampus untuk memantau kedisiplinan perkuliahan.</p>
  <ul class="plain">
    <li>Booking baru untuk hari berikutnya tidak dapat dibuat selama masih ada kelas yang sudah selesai namun belum Anda laporkan.</li>
    <li>Bila dosen tidak masuk atau diganti hari lain, booking langsung berstatus <strong>Selesai</strong> dan ruang dibuka kembali agar dapat dipesan taruna lain.</li>
  </ul>
  <?php if (!$enabled): ?><div class="alert alert-warning">Kewajiban pelaporan sedang dinonaktifkan oleh admin.</div><?php endif; ?>
  <?php if ($blockDate): ?><div class="alert alert-error">Booking baru ditahan sampai semua laporan di bawah ini terisi (kelas tertua: <?= e(tgl_id($blockDate, false)) ?>).</div><?php endif; ?>
</div>
<?php if (!$rows): ?><div class="card"><div class="empty">Tidak ada kelas yang perlu dilaporkan. Terima kasih.</div></div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="card">
  <div class="card-head"><h3><?= e($r['course_name'] ?: 'Kelas') ?> · <?= e($r['lecturer_name']) ?></h3><?= (int) $r['ended'] ? '<span class="badge badge-danger">Sudah selesai</span>' : '<span class="badge badge-warn">Sedang berlangsung</span>' ?></div>
  <p class="muted"><?= e($r['code']) ?> · <?= e($r['room_name']) ?><?= $r['campus'] ? ' (' . e($r['campus']) . ')' : '' ?> · <?= e(tgl_id($r['booking_date'])) ?> · <?= e(hm($r['start_time'])) ?>–<?= e(hm($r['end_time'])) ?></p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <div class="form-group"><label>Kehadiran dosen <span class="req">*</span></label>
      <?php foreach (AttendanceModel::TARUNA_CHOICES as $k => $lab): ?>
        <label class="check"><input type="radio" name="status" value="<?= e($k) ?>" required> <?= e($lab) ?></label>
      <?php endforeach; ?></div>
    <div class="form-grid">
      <div class="form-group"><label for="note<?= (int) $r['id'] ?>">Catatan (wajib bila tidak masuk)</label><input type="text" id="note<?= (int) $r['id'] ?>" name="note" maxlength="160" placeholder="Contoh: dosen sakit / dinas luar"></div>
      <div class="form-group"><label for="rd<?= (int) $r['id'] ?>">Tanggal pengganti (bila diganti hari lain)</label><input type="date" id="rd<?= (int) $r['id'] ?>" name="replacement_date"></div>
    </div>
    <button class="btn btn-gold" type="submit">Kirim Laporan</button>
  </form>
</div>
<?php endforeach; ?>
<?= $this->endSection() ?>
