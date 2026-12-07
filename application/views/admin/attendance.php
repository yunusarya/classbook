<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card">
  <div class="card-head"><h2><?= e(tgl_id($date)) ?></h2>
    <form method="get" class="flex">
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/attendance?date=' . $prev)) ?>">&laquo; Kemarin</a>
      <input type="date" name="date" value="<?= e($date) ?>" style="width:auto">
      <button class="btn btn-sm" type="submit">Lihat</button>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/attendance?date=' . $next)) ?>">Besok &raquo;</a>
      <a class="btn btn-outline btn-sm" href="<?= e(url('admin/attendance?date=' . date('Y-m-d'))) ?>">Hari ini</a>
    </form></div>
  <p class="muted">Cek kehadiran dosen pada jadwal yang disetujui. Hasilnya dipakai pada Rekap Dosen bulanan untuk Akademik dan HRD.</p>
  <div class="flex" style="gap:10px;flex-wrap:wrap">
    <span class="badge badge-ok">Hadir: <?= (int) $cnt['hadir'] ?></span>
    <span class="badge badge-danger">Tidak hadir: <?= (int) $cnt['tidak_hadir'] ?></span>
    <span class="badge badge-warn">Diganti: <?= (int) $cnt['diganti'] ?></span>
    <span class="badge badge-muted">Belum dicek: <?= (int) $cnt['belum'] ?></span>
    <?php if ($cnt['belum'] > 0 && can_edit()): ?>
    <form method="post" data-confirm="Tandai Hadir untuk <?= (int) $cnt['belum'] ?> jadwal yang belum dicek pada tanggal ini?"><?= csrf_field() ?><input type="hidden" name="action" value="all"><input type="hidden" name="date" value="<?= e($date) ?>"><button class="btn btn-gold btn-sm" type="submit">Tandai semua yang belum dicek: Hadir</button></form>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <?php if (!$list): ?><div class="empty">Tidak ada jadwal berdosen yang disetujui pada tanggal ini.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Jam</th><th>Dosen</th><th>Mata kuliah</th><th>Ruang</th><th>Status</th><th><?= can_edit() ? 'Catatan &amp; aksi' : 'Catatan' ?></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?>
    <tr><td class="nowrap"><?= e(hm($r['start_time'])) ?>–<?= e(hm($r['end_time'])) ?></td>
      <td><strong><?= e($r['lecturer_name']) ?></strong> <?= wa_lecturer_button($r, 'admin') ?><?php if (!empty($r['taruna_name'])): ?><br><small class="muted">Pemesan: <?= e($r['taruna_name']) ?></small> <?= wa_icon_button($r['whatsapp'] ?? '', 'Halo ' . $r['taruna_name'] . ' (NIM ' . $r['nim'] . '), terkait kehadiran dosen ' . $r['lecturer_name'] . ' pada ' . ($r['course_name'] ?: 'mata kuliah') . ' (' . $r['room_name'] . ', ' . tgl_pendek($r['booking_date']) . ' pukul ' . hm($r['start_time']) . '–' . hm($r['end_time']) . '). ', 'Kirim WhatsApp ke ' . $r['taruna_name']) ?><?php endif; ?></td><td><?= e($r['course_name'] ?: '-') ?></td><td><?= e($r['room_name']) ?><?= $r['campus'] ? ' <small>(' . e($r['campus']) . ')</small>' : '' ?></td>
      <td><?php if ($r['attendance'] === 'hadir'): ?><span class="badge badge-ok">Hadir</span><?php elseif ($r['attendance'] === 'tidak_hadir'): ?><span class="badge badge-danger">Tidak hadir</span><?php elseif ($r['attendance'] === 'diganti'): ?><span class="badge badge-warn">Diganti hari lain</span><?php else: ?><span class="badge badge-muted">Belum dicek</span><?php endif; ?>
        <?php if ($r['attendance_at']): ?><br><small><?= e(dt_id($r['attendance_at'])) ?><?= $r['attendance_source'] === 'taruna' ? ' · dilaporkan taruna' : '' ?></small><?php endif; ?><?php if ($r['replacement_date']): ?><br><small>Pengganti: <?= e(tgl_id($r['replacement_date'], false)) ?></small><?php endif; ?><?= $r['status'] === 'selesai' ? '<br><small>Booking Selesai (ruang dibuka)</small>' : '' ?></td>
      <?php if (!can_edit()): ?><td><?= e($r['attendance_note'] ?? '') ?: '-' ?></td></tr>
      <?php continue; endif; ?>
      <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="set"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
        <input type="text" name="note" value="<?= e($r['attendance_note'] ?? '') ?>" maxlength="160" placeholder="Catatan (opsional)" style="min-width:150px">
        <button class="btn btn-sm" name="status" value="hadir" type="submit">Hadir</button>
        <button class="btn btn-danger btn-sm" name="status" value="tidak_hadir" type="submit">Tidak hadir</button>
        <button class="btn btn-outline btn-sm" name="status" value="diganti" type="submit">Diganti hari lain</button>
        <?php if ($r['attendance']): ?><button class="btn btn-outline btn-sm" name="status" value="" type="submit">Reset</button><?php endif; ?></form></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
