<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div style="max-width:760px;margin:0 auto">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2>Identitas</h2>
    <div class="form-grid">
      <div class="form-group"><label>NIM</label><input type="text" value="<?= e($me['nim']) ?>" disabled></div>
      <div class="form-group"><label>Nama</label><input type="text" value="<?= e($me['name']) ?>" disabled></div>
      <div class="form-group"><label>Program Studi</label><input type="text" value="<?= e($me['program_name'] ?: '-') ?>" disabled></div>
      <div class="form-group"><label for="class_group">Kelas <span class="req">*</span></label><?= class_group_select('class_group', is_post() ? strtoupper(post('class_group')) : (string) ($me['class_group'] ?? ''), true) ?></div>
      <div class="form-group"><label for="semester">Semester</label>
        <select id="semester" name="semester">
          <?php foreach (semester_options() as $s): ?>
            <option value="<?= $s ?>" <?= (int) oldv('semester', (string) $me['semester']) === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="whatsapp">Nomor WhatsApp</label>
        <input type="text" id="whatsapp" name="whatsapp" value="<?= e(oldv('whatsapp', wa_display($me['whatsapp']))) ?>" inputmode="tel" required data-wa></div>
    </div>
    <p class="hint" style="margin-top:-6px">NIM, nama, dan kelas hanya dapat diubah oleh admin.</p>
    <?php foreach ($fields as $f): echo render_field($f, cf_posted($f, $fv)); endforeach; ?>
    <button class="btn" type="submit">Simpan Perubahan</button>
  </form>

  <form class="card" method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <h2>Ganti Password</h2>
    <div class="form-grid">
      <div class="form-group"><label for="current">Password saat ini</label><input type="password" id="current" name="current" required autocomplete="current-password"></div>
      <div class="form-group"><label for="new">Password baru</label><input type="password" id="new" name="new" minlength="8" maxlength="64" required autocomplete="new-password"></div>
      <div class="form-group"><label for="new2">Ulangi password baru</label><input type="password" id="new2" name="new2" minlength="8" maxlength="64" required autocomplete="new-password"></div>
    </div>
    <button class="btn" type="submit">Ganti Password</button>
  </form>
</div>
<?= $this->endSection() ?>
