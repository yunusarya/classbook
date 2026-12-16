<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<div class="card">
  <h2>Daftar admin</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Hak akses</th><th>Login terakhir</th><th>Ganti password</th><th></th></tr></thead><tbody>
    <?php foreach ($admins as $a): ?>
      <tr><td><strong><?= e($a['username']) ?></strong><?= (int) $a['id'] === (int) $admin['id'] ? ' <span class="badge badge-info">Anda</span>' : '' ?></td>
        <td><?= e($a['name']) ?></td>
        <td><?php if ((int) $a['id'] === (int) $admin['id']): ?><?= e(Roles::label(Roles::of($a))) ?><?php else: ?>
          <form method="post" class="flex"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
          <select name="role" style="width:190px"><?php foreach (Roles::labels() as $rk => $rl): ?><option value="<?= e($rk) ?>"<?= Roles::of($a) === $rk ? ' selected' : '' ?>><?= e($rl) ?></option><?php endforeach; ?></select><button class="btn btn-outline btn-sm">Simpan</button></form><?php endif; ?></td>
        <td><?php if (Roles::of($a) === Roles::ADMIN): ?><span class="badge badge-info">Akses penuh</span><?php else: $pp = Roles::perms($a); ?>
          <details class="perm-box"><summary><?= count($pp) ? e(count($pp)) . ' hak akses' : 'Belum ada hak akses' ?></summary>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="perms"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
          <?= perm_grid($pp, 'u' . (int) $a['id']) ?><button class="btn btn-gold btn-sm" type="submit">Simpan hak akses</button></form></details><?php endif; ?></td>
        <td><?= e(dt_id($a['last_login'])) ?></td>
        <td><form method="post" class="flex"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
          <input type="password" name="password" placeholder="Password baru (min. 8)" minlength="8" style="width:200px" autocomplete="new-password" required><button class="btn btn-outline btn-sm">Ganti</button></form></td>
        <td><?php if ((int) $a['id'] !== (int) $admin['id']): ?>
          <form method="post" data-confirm="Hapus admin <?= e($a['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<form class="card" method="post" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Tambah akun baru</h2>
  <p class="hint" style="margin-top:-6px">Admin = akses penuh. Staf = hanya fitur yang dicentang (lihat dan/atau edit). Edit otomatis mencakup lihat. Akun Akademik/Rumah Tangga lama tetap memakai hak bawaan sampai hak aksesnya disimpan manual. Staf login di <strong><?= e(url('admin/staf')) ?></strong>.</p>
  <div class="form-grid">
    <div class="form-group"><label>Nama lengkap</label><input type="text" name="name" value="<?= e(oldv('name')) ?>" required></div>
    <div class="form-group"><label>Username</label><input type="text" name="username" value="<?= e(oldv('username')) ?>" required></div>
    <div class="form-group"><label>Peran</label><select name="role"><?php foreach (Roles::labels() as $rk => $rl): if ((PortalSso::enabled() && $rk === 'admin') || in_array($rk, array('akademik', 'rumah_tangga'), true)) { continue; } ?><option value="<?= e($rk) ?>"<?= oldv('role') === $rk ? ' selected' : '' ?>><?= e($rl) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Password (min. 8)</label><input type="password" name="password" minlength="8" required autocomplete="new-password"></div>
  </div>
  <div class="form-group"><label>Hak akses (untuk peran Staf)</label><?= perm_grid(array(), 'n') ?></div>
  <button class="btn btn-gold" type="submit">Tambah Admin</button>
</form>
<?= $this->endSection() ?>
