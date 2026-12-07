<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card">
  <div class="auth-brand">
    <?= logo_html(58) ?>
    <h1><?= e(setting('app_name', 'AMNI ClassBook')) ?></h1>
    <div class="gold-rule"></div>
    <p class="mt"><?= !empty($staf) ? 'Login Staf (Akademik / Rumah Tangga)' : 'Panel Administrator' ?></p>
  </div>
  <?= flash_render() ?>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url(!empty($staf) ? 'admin/staf' : 'admin/login')) ?>">
    <?= csrf_field() ?>
    <div class="form-group"><label for="username">Username</label>
      <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autofocus required></div>
    <div class="form-group"><label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required></div>
    <button class="btn btn-gold btn-block" type="submit">Masuk</button>
  </form>
  <div class="auth-links"><a href="<?= e(url('login.php')) ?>">&larr; Login Taruna</a></div>
</div>
<?= $this->endSection() ?>
