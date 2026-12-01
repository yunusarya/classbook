<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card"><div class="auth-brand"><?= logo_html(54) ?><h1>Pendaftaran ditutup</h1></div>
  <div class="alert alert-info">Pendaftaran mandiri sedang dinonaktifkan. Silakan hubungi admin untuk dibuatkan akun.</div>
  <a class="btn btn-block" href="<?= e(url('login')) ?>">Kembali ke Login</a></div>
<?= $this->endSection() ?>
