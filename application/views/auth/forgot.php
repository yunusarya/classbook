<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card">
  <div class="auth-brand"><?= logo_html(58) ?><h1>Lupa Password</h1><div class="gold-rule"></div>
    <p class="mt">Masukkan NIM Anda. Tautan untuk membuat password baru akan dikirim ke WhatsApp yang terdaftar.</p></div>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <?php if ($sent): ?>
    <div class="alert alert-success">Jika NIM terdaftar dan nomor WhatsApp-nya terisi, tautan reset sudah dikirim (berlaku 30 menit). Periksa WhatsApp Anda. Bila tidak masuk dalam beberapa menit, hubungi admin.</div>
    <a class="btn btn-gold btn-block" href="<?= e(url('login')) ?>">Kembali ke Login</a>
  <?php else: ?>
  <form method="post" action="<?= e(url('lupa-password')) ?>">
    <?= csrf_field() ?>
    <div class="form-group"><label for="nim">NIM</label><input type="text" id="nim" name="nim" value="<?= e($nim) ?>" autofocus required data-upper></div>
    <button class="btn btn-gold btn-block" type="submit">Kirim Tautan Reset ke WhatsApp</button>
  </form>
  <div class="auth-links"><a href="<?= e(url('login')) ?>">Kembali ke Login</a></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
