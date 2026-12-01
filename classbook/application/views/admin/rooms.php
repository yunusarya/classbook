<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
  <h2><?= $edit ? 'Edit ruang: ' . e($edit['name']) : 'Tambah ruang kelas baru' ?></h2>
  <div class="form-grid">
    <div class="form-group"><label for="name">Nama ruang <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($f['name']) ?>" required maxlength="100" placeholder="Contoh: Sabang 501"></div>
    <div class="form-group"><label for="building_id">Gedung</label><select id="building_id" name="building_id"><option value="">- Tanpa gedung -</option>
      <?php foreach ($buildings as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) $f['building_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="code">Kode ruang</label><input type="text" id="code" name="code" value="<?= e($f['code']) ?>" maxlength="30" placeholder="Contoh: S101"></div>
    <div class="form-group"><label for="floor">Lantai</label><input type="number" id="floor" name="floor" value="<?= e($f['floor']) ?>" min="0" max="99"></div>
    <div class="form-group"><label for="capacity">Kapasitas (orang)</label><input type="number" id="capacity" name="capacity" value="<?= e($f['capacity']) ?>" min="0"><div class="hint">Isi 0 jika tidak dibatasi.</div></div>
    <div class="form-group"><label for="facilities">Fasilitas</label><input type="text" id="facilities" name="facilities" value="<?= e($f['facilities']) ?>" maxlength="255" placeholder="AC, Proyektor, Whiteboard"></div>
    <div class="form-group"><label for="campus">Kampus</label><select id="campus" name="campus"><option value="">Semua kampus</option>
      <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $f['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
      <div class="hint">Ruang hanya muncul bagi taruna yang memilih kampus ini.</div></div>
  </div>
  <div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> Ruang aktif (dapat dipesan)</label></div>
  <div class="flex"><button class="btn btn-gold" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Ruang' ?></button>
    <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/rooms.php')) ?>">Batal</a><?php endif; ?></div>
</form>

<form class="card no-print" method="get"><div class="filters">
  <div class="form-group"><label>Cari (nama / kode)</label><input type="search" name="q" value="<?= e($flt['q']) ?>"></div>
  <div class="form-group"><label>Gedung</label><select name="building"><option value="">Semua</option><option value="none" <?= $flt['building'] === 'none' ? 'selected' : '' ?>>Tanpa gedung</option>
    <?php foreach ($buildings as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (string) $flt['building'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Status</label><select name="status"><option value="">Semua</option><option value="active" <?= $flt['status'] === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $flt['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
  <div class="form-group flex"><button class="btn" type="submit">Terapkan</button><a class="btn btn-outline" href="<?= e(url('admin/rooms')) ?>">Reset</a></div>
</div></form>
<div class="card">
  <h2>Daftar ruang (<?= count($rooms) ?>)</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Ruang</th><th>Gedung</th><th>Kampus</th><th>Lantai</th><th class="num">Kapasitas</th><th class="num">Aset</th><th class="num">Total booking</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rooms as $r): ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong><?= $r['code'] ? '<br><small>' . e($r['code']) . '</small>' : '' ?></td>
        <td><?= $r['building_name'] ? e($r['building_name']) : '<small>-</small>' ?></td>
        <td><?= $r['campus'] ? '<span class="chip">' . e($r['campus']) . '</span>' : '<small>Semua</small>' ?></td>
        <td><?= $r['floor'] !== null ? (int) $r['floor'] : '-' ?></td>
        <td class="num"><?= (int) $r['capacity'] > 0 ? (int) $r['capacity'] : '-' ?></td>
        <td class="num"><a href="<?= e(url('admin/room_assets?room_id=' . (int) $r['id'])) ?>"><?= (int) $r['asset_count'] ?> item</a></td>
        <td class="num"><?= (int) $r['total_bookings'] ?><?= $r['upcoming'] ? ' <small>(' . (int) $r['upcoming'] . ' mendatang)</small>' : '' ?></td>
        <td><?= $r['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-outline btn-sm" href="<?= e(url('admin/room_assets?room_id=' . (int) $r['id'])) ?>">Isi ruang</a>
          <a class="btn btn-outline btn-sm" href="<?= e(url('admin/rooms?edit=' . (int) $r['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-outline btn-sm"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <form method="post" data-confirm="Hapus ruang <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">Ruang yang sudah memiliki riwayat booking tidak dapat dihapus; nonaktifkan agar tidak muncul di pencarian namun laporan tetap utuh.</p>
</div>
<?= $this->endSection() ?>
