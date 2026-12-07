<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card">
  <div class="auth-brand">
    <?= logo_html(58) ?>
    <h1><?= e(setting('app_name', 'AMNI ClassBook')) ?></h1>
    <div class="gold-rule"></div>
    <p class="mt">Booking ruang kelas · Login Taruna</p>
  </div>
  <?= flash_render() ?>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on" action="<?= e(url('login')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="form-group">
      <label for="nim">NIM</label>
      <input type="text" id="nim" name="nim" value="<?= e($nim) ?>" autocomplete="username" autofocus required data-upper>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-gold btn-block" type="submit">Masuk</button>
  </form>
  <div class="auth-links">
    <?php if (setting('allow_registration', '1') === '1'): ?>
      Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sebagai taruna</a><br>
    <?php endif; ?>
    <span class="muted">Lupa password? Hubungi admin untuk reset.</span><br>
    <a href="<?= e(url('dosen/login')) ?>">Login Dosen</a><br>
    <?php if (!PortalSso::enabled()): ?><a href="<?= e(url('admin/login.php')) ?>">Login Admin</a><?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
