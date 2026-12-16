<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="card no-print" method="get">
  <div class="filters">
    <div class="form-group"><label>Cari (NIM / nama / WA)</label><input type="search" name="q" value="<?= e($q) ?>"></div>
    <div class="form-group"><label>Program Studi</label><select name="program_id"><option value="">Semua</option>
      <?php foreach ($programs as $pr): ?><option value="<?= (int) $pr['id'] ?>" <?= $programId === (int) $pr['id'] ? 'selected' : '' ?>><?= e($pr['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Semester</label><select name="semester"><option value="">Semua</option>
      <?php foreach (semester_options() as $s): ?><option value="<?= $s ?>" <?= $semester === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Status akun</label><select name="status"><option value="">Semua</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <div class="form-group"><label>Riwayat booking</label><select name="booked"><option value="">Semua</option>
      <option value="yes" <?= $booked === 'yes' ? 'selected' : '' ?>>Sudah pernah booking</option><option value="no" <?= $booked === 'no' ? 'selected' : '' ?>>Belum pernah booking</option></select></div>
    <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/taruna.php')) ?>">Reset</a></div>
  </div>
</form>
<div class="card">
  <div class="card-head"><h2><?= number_format($total, 0, ',', '.') ?> taruna</h2>
    <div class="flex"><a class="btn btn-outline btn-sm" href="<?= e(url('admin/taruna.php' . qs(['export' => 'csv'], ['page']))) ?>">Ekspor CSV</a>
      <?php if (can_do('taruna_edit')): ?><button class="btn btn-danger btn-sm" type="submit" form="bulkForm">Hapus Terpilih</button>
      <a class="btn btn-gold btn-sm" href="<?= e(url('admin/taruna_form.php')) ?>">+ Tambah Taruna</a><?php endif; ?></div></div>
  <?php if (can_do('taruna_edit')): ?><form id="bulkForm" method="post" data-bulk-confirm="Hapus {n} taruna terpilih beserta SELURUH riwayat booking mereka? Tindakan ini tidak dapat dibatalkan." data-bulk-empty="Pilih minimal satu taruna lebih dulu (centang kotak di kiri nama).">
    <?= csrf_field() ?><input type="hidden" name="action" value="bulk_delete"><input type="hidden" name="qs" value="<?= e($curQs) ?>"></form><?php endif; ?>
  <?php if (!$rows): ?><div class="empty">Tidak ada data taruna.</div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><?php if (can_do('taruna_edit')): ?><th style="width:28px"><input type="checkbox" data-check-all="ids[]" aria-label="Pilih semua"></th><?php endif; ?><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Kelas</th><th>Smt</th><th>WhatsApp</th><th class="num">Booking</th><th>Status</th><?php if (can_do('taruna_edit')): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($rows as $t): $hidden = csrf_field() . '<input type="hidden" name="id" value="' . (int) $t['id'] . '"><input type="hidden" name="qs" value="' . e($curQs) . '">'; ?>
      <tr><?php if (can_do('taruna_edit')): ?><td><input type="checkbox" name="ids[]" value="<?= (int) $t['id'] ?>" form="bulkForm" aria-label="Pilih <?= e($t['nim']) ?>"></td><?php endif; ?><td><strong><?= e($t['nim']) ?></strong></td><td><?= e($t['name']) ?></td><td><?= e($t['program_name'] ?: '-') ?></td><td><?= e($t['class_group'] ?: '-') ?></td><td><?= (int) $t['semester'] ?></td>
        <td><div class="wa-cell"><?= wa_icon_button($t['whatsapp'], wa_message_for_taruna($t), 'Kirim WhatsApp ke ' . $t['name']) ?><span><?= e(wa_display($t['whatsapp'])) ?></span></div></td>
        <td class="num"><?= (int) $t['total_bookings'] ?></td>
        <td><?= $t['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
        <?php if (can_do('taruna_edit')): ?><td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(url('admin/taruna_form.php?id=' . (int) $t['id'])) ?>">Edit</a>
          <?php if ($t['is_active'] && Roles::current() === Roles::ADMIN): ?><form method="post"><?= $hidden ?><input type="hidden" name="action" value="impersonate"><button class="btn btn-gold btn-sm" title="Masuk ke dashboard mahasiswa ini">Login sebagai</button></form><?php endif; ?>
          <form method="post"><?= $hidden ?><input type="hidden" name="action" value="toggle"><button class="btn btn-outline btn-sm"><?= $t['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="Hapus taruna <?= e($t['nim']) ?> beserta <?= (int) $t['total_bookings'] ?> riwayat bookingnya? Tindakan ini tidak dapat dibatalkan."><?= $hidden ?><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm">Hapus</button></form>
        </div></td><?php endif; ?></tr>
    <?php endforeach; ?></tbody></table></div>
  <?= pager_html($pg) ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
