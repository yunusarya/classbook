<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="auth-card wide">
  <div class="auth-brand">
    <?= logo_html(54) ?>
    <h1>Daftar Akun Taruna</h1>
    <div class="gold-rule"></div>
    <p class="mt">Lengkapi identitas untuk dapat memesan ruang kelas</p>
  </div>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off" action="<?= e(url('register')) ?>">
    <div class="hp-field" aria-hidden="true"><label>Jangan diisi<input type="text" name="website_url" value="" tabindex="-1" autocomplete="off"></label></div>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label for="nim">NIM <span class="req">*</span></label>
        <input type="text" id="nim" name="nim" value="<?= e(oldv('nim')) ?>" required data-upper></div>
      <div class="form-group"><label for="name">Nama lengkap <span class="req">*</span></label>
        <input type="text" id="name" name="name" value="<?= e(oldv('name')) ?>" required maxlength="120"></div>
      <div class="form-group"><label for="program_id">Program Studi <span class="req">*</span></label>
        <select id="program_id" name="program_id" required>
          <option value="">— Pilih program studi —</option>
          <?php foreach ($programs as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= oldv('program_id') == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="class_group">Kelas <span class="req">*</span></label>
        <?= class_group_select('class_group', strtoupper((string) oldv('class_group')), true) ?></div>
      <div class="form-group"><label for="semester">Semester <span class="req">*</span></label>
        <select id="semester" name="semester" required>
          <option value="">— Pilih semester —</option>
          <?php foreach (semester_options() as $s): ?>
            <option value="<?= $s ?>" <?= oldv('semester') == $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="whatsapp">Nomor WhatsApp <span class="req">*</span></label>
        <input type="text" id="whatsapp" name="whatsapp" value="<?= e(oldv('whatsapp')) ?>" inputmode="tel" placeholder="08xxxxxxxxxx" required data-wa></div>
    </div>
    <?php foreach ($fields as $f): echo render_field($f, cf_posted($f)); endforeach; ?>
    <div class="form-grid">
      <div class="form-group"><label for="password">Password <span class="req">*</span></label>
        <input type="password" id="password" name="password" minlength="8" maxlength="64" required autocomplete="new-password"></div>
      <div class="form-group"><label for="password2">Ulangi password <span class="req">*</span></label>
        <input type="password" id="password2" name="password2" minlength="8" maxlength="64" required autocomplete="new-password"></div>
    </div>
    <button class="btn btn-gold btn-block" type="submit">Buat Akun</button>
  </form>
  <div class="auth-links">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></div>
</div>
<?= $this->endSection() ?>
