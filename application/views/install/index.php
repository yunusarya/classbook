<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card wide">
  <div class="auth-brand"><?= logo_html(54) ?><h1>Pemasangan AMNI ClassBook</h1><div class="gold-rule"></div></div>
<?php if ($state === 'nodb'): ?>
  <div class="alert alert-error">Aplikasi belum dapat terhubung ke basis data. Buka berkas <strong>.env</strong> di folder utama aplikasi, isi <code>database.default.hostname</code>, <code>database</code>, <code>username</code>, dan <code>password</code>, lalu muat ulang halaman ini.</div>
<?php elseif ($state === 'done'): ?>
  <div class="alert alert-success">Aplikasi sudah terpasang. Halaman pemasangan dikunci.</div>
  <a class="btn btn-gold btn-block" href="<?= e(url('admin/login')) ?>">Ke Login Admin</a>
<?php else: ?>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('install')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>Nama aplikasi</label><input type="text" name="app_name" value="<?= e($v['app_name']) ?>" required></div>
      <div class="form-group"><label>Nama institusi</label><input type="text" name="institution" value="<?= e($v['institution']) ?>"></div>
      <div class="form-group"><label>Username admin</label><input type="text" name="username" value="<?= e($v['username']) ?>" required></div>
      <div class="form-group"><label>Nama admin</label><input type="text" name="name" value="<?= e($v['name']) ?>" required></div>
      <div class="form-group"><label>Password (min. 10 karakter)</label><input type="password" name="password" minlength="10" maxlength="64" required autocomplete="new-password"></div>
      <div class="form-group"><label>Ulangi password</label><input type="password" name="password2" minlength="10" maxlength="64" required autocomplete="new-password"></div>
    </div>
    <button class="btn btn-gold btn-block" type="submit">Pasang Sekarang</button>
  </form>
<?php endif; ?>
</div>
<?= $this->endSection() ?>
