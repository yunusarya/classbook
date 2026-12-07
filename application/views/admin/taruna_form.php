<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div style="max-width:820px">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card" method="post" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label for="nim">NIM <span class="req">*</span></label><input type="text" id="nim" name="nim" value="<?= e($v['nim']) ?>" required data-upper></div>
      <div class="form-group"><label for="name">Nama lengkap <span class="req">*</span></label><input type="text" id="name" name="name" value="<?= e($v['name']) ?>" required maxlength="120"></div>
      <div class="form-group"><label for="program_id">Program Studi <span class="req">*</span></label>
        <select id="program_id" name="program_id" required><option value="">— Pilih program studi —</option>
          <?php foreach ($programs as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (string) $v['program_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?><?= $p['is_active'] ? '' : ' (nonaktif)' ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="class_group">Kelas</label>
        <?= class_group_select('class_group', (string) $v['class_group'], false, '— Belum diisi —') ?></div>
      <div class="form-group"><label for="semester">Semester <span class="req">*</span></label>
        <select id="semester" name="semester" required><option value="">— Pilih —</option>
          <?php foreach (semester_options() as $s): ?><option value="<?= $s ?>" <?= (string) $v['semester'] === (string) $s ? 'selected' : '' ?>>Semester <?= $s ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="whatsapp">Nomor WhatsApp <span class="req">*</span></label><input type="text" id="whatsapp" name="whatsapp" value="<?= e($v['whatsapp']) ?>" inputmode="tel" required data-wa></div>
      <div class="form-group"><label for="password"><?= $t ? 'Reset password (kosongkan bila tidak diubah)' : 'Password awal' ?><?= $t ? '' : ' <span class="req">*</span>' ?></label>
        <input type="password" id="password" name="password" minlength="8" maxlength="64" <?= $t ? '' : 'required' ?> autocomplete="new-password"></div>
    </div>
    <?php foreach ($fields as $f): if (!$f['is_active'] && !isset($fv[(int) $f['id']])) { continue; }
        echo render_field($f, cf_posted($f, $fv)); endforeach; ?>
    <div class="form-group"><label class="check"><input type="checkbox" name="is_active" value="1" <?= $v['is_active'] ? 'checked' : '' ?>> Akun aktif (dapat login)</label></div>
    <div class="flex"><button class="btn btn-gold" type="submit">Simpan</button><a class="btn btn-outline" href="<?= e(url('admin/taruna.php')) ?>">Batal</a></div>
  </form>
</div>
<?= $this->endSection() ?>
