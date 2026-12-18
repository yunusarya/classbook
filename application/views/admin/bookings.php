<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get">
  <div class="filters">
    <div class="form-group"><label>Cari (NIM / nama / kode)</label><input type="search" name="q" value="<?= e($f['q']) ?>"></div>
    <div class="form-group"><label>Dari tanggal</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="form-group"><label>Sampai tanggal</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="form-group"><label>Ruang</label><select name="room_id"><option value="">Semua</option>
      <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $f['room_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Program studi</label><select name="program_id"><option value="">Semua</option>
      <?php foreach ($programs as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $f['program_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Semester</label><select name="semester"><option value="">Semua</option>
      <?php foreach (semester_options() as $s): ?><option value="<?= $s ?>" <?= $f['semester'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Kampus</label><select name="campus"><option value="">Semua</option>
      <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $f['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="">Semua</option>
      <?php foreach (['pending', 'approved', 'rejected', 'cancelled', 'selesai'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
    <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/bookings.php')) ?>">Reset</a></div>
  </div>
</form>

<div class="card">
  <div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> booking</h2>
    <?php if (can_do('booking_edit')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('admin/booking_form.php')) ?>">+ Buat Booking Manual</a><?php endif; ?></div>
  <?php if (!$rows): ?><div class="empty">Tidak ada booking yang sesuai filter.</div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Kode</th><th>Tanggal &amp; Jam</th><th>Ruang</th><th>Peminjam</th><th>Kampus · Mata Kuliah / Dosen</th><th>Keperluan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $b):
        $msg = 'Halo ' . $b['taruna_name'] . ', terkait booking ' . $b['code'] . ' (' . $b['room_name'] . ', ' . tgl_id($b['booking_date']) . ' ' . hm($b['start_time']) . '–' . hm($b['end_time']) . ') di ' . setting('app_name', 'AMNI ClassBook') . '. Status: ' . status_label($b['status']) . '.';
        $hidden = csrf_field() . '<input type="hidden" name="id" value="' . (int) $b['id'] . '"><input type="hidden" name="qs" value="' . e($curQs) . '">'; ?>
      <tr>
        <td><strong><?= e($b['code']) ?></strong></td>
        <td class="nowrap"><?= e(tgl_pendek($b['booking_date'])) ?><br><small><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></small></td>
        <td><?= e($b['room_name']) ?></td>
        <td><?= borrower_link($b, 'admin') ?><br><small><?= e($b['nim']) ?> · <?= e($b['program_name'] ?: '-') ?> · Smt <?= (int) $b['semester'] ?></small></td>
        <td><?= $b['campus'] ? '<span class="chip">' . e($b['campus']) . '</span><br>' : '' ?><?= e($b['course_name'] ?: '-') ?><?= $b['lecturer_name'] ? '<br><small>' . e($b['lecturer_name']) . '</small>' : '' ?><?= combined_badge($b) ?></td>
        <td><?= e(str_cut($b['purpose'], 50)) ?><?= $b['participants'] ? '<br><small>' . (int) $b['participants'] . ' peserta</small>' : '' ?></td>
        <td><?= status_badge($b['status']) ?></td>
        <td><div class="actions">
          <?php if (can_do('booking_edit')): ?>
          <?php if ($b['status'] === 'pending'): ?>
            <form method="post"><?= $hidden ?><input type="hidden" name="action" value="approve"><button class="btn btn-ok btn-sm">Setujui</button></form>
            <form method="post" data-confirm="Tolak booking <?= e($b['code']) ?>?"><?= $hidden ?><input type="hidden" name="action" value="reject"><button class="btn btn-danger btn-sm">Tolak</button></form>
          <?php elseif ($b['status'] === 'approved'): ?>
            <form method="post" data-confirm="Batalkan booking <?= e($b['code']) ?>?"><?= $hidden ?><input type="hidden" name="action" value="cancel"><button class="btn btn-danger btn-sm">Batalkan</button></form>
          <?php endif; ?>
          <?php endif; ?>
          <?php if (in_array($b['status'], ['pending', 'approved'], true) && can_do('booking_edit')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/booking_room.php?id=' . (int) $b['id'])) ?>">Ganti Ruang</a><?php endif; ?>
          <?php if (can_do('booking_edit')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/booking_form.php?id=' . (int) $b['id'])) ?>">Edit</a><?php endif; ?>
          <?= wa_icon_button($b['whatsapp'], $msg, 'Kirim WhatsApp ke ' . $b['taruna_name']) ?>
          <?php if (can_do('booking_edit')): ?><form method="post" data-confirm="Hapus permanen booking <?= e($b['code']) ?>? Tindakan ini tidak dapat dibatalkan."><?= $hidden ?><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm">Hapus</button></form><?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= pager_html($pg) ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
