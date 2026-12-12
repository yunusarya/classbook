<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card">
  <div class="auth-brand"><?= logo_html(58) ?><h1>Password Baru</h1><div class="gold-rule"></div></div>
  <?php if (!$valid): ?>
    <div class="alert alert-error">Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.</div>
    <a class="btn btn-gold btn-block" href="<?= e(url('lupa-password')) ?>">Minta Tautan Baru</a>
  <?php else: ?>
    <p class="mt">Halo <strong><?= e($name) ?></strong> (NIM <?= e($nim) ?>). Buat password baru Anda.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-group"><label for="password">Password baru</label><input type="password" id="password" name="password" minlength="8" maxlength="64" required autocomplete="new-password" autofocus></div>
      <div class="form-group"><label for="password2">Ulangi password baru</label><input type="password" id="password2" name="password2" minlength="8" maxlength="64" required autocomplete="new-password"></div>
      <button class="btn btn-gold btn-block" type="submit">Simpan Password</button>
    </form>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
