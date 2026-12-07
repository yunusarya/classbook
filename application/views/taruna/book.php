<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div style="max-width:760px;margin:0 auto">
  <?php foreach ($formErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <div class="card">
    <h2>Konfirmasi pemesanan</h2>
    <div class="summary-box">
      <dl class="kv">
        <dt>Ruang</dt><dd><?= e($room['name']) ?><?= $room['floor'] !== null ? ' · Lantai ' . (int) $room['floor'] : '' ?></dd>
        <dt>Tanggal</dt><dd><?= e(tgl_id($date)) ?></dd>
        <dt>Jam</dt><dd><?= e($start) ?> – <?= e($end) ?> (<?= e(fmt_hours($dur)) ?> jam)</dd>
        <?php if ((int) $room['capacity'] > 0): ?><dt>Kapasitas</dt><dd><?= (int) $room['capacity'] ?> orang</dd><?php endif; ?>
      </dl>
    </div>
  </div>

  <div class="card">
    <h3>Identitas peminjam</h3>
    <dl class="kv">
      <dt>NIM</dt><dd><?= e($me['nim']) ?></dd>
      <dt>Nama</dt><dd><?= e($me['name']) ?></dd>
      <dt>Program Studi</dt><dd><?= e($me['program_name'] ?: '-') ?><?= !empty($me['class_group']) ? ' · Kelas ' . e($me['class_group']) : '' ?></dd>
      <dt>Semester</dt><dd><?= (int) $me['semester'] ?></dd>
      <dt>WhatsApp</dt><dd><?= e(wa_display($me['whatsapp'])) ?></dd>
      <?php foreach ($fields as $f): ?>
        <dt><?= e($f['label']) ?></dt><dd><?= e($fv[(int) $f['id']] ?? '-') ?: '-' ?></dd>
      <?php endforeach; ?>
    </dl>
    <p class="hint">Data tidak sesuai? Perbarui di <a href="<?= e(url('taruna/profile.php')) ?>">Profil</a> atau hubungi admin.</p>
  </div>

  <form class="card" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="room" value="<?= $roomId ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <input type="hidden" name="start" value="<?= e($start) ?>">
    <input type="hidden" name="end" value="<?= e($end) ?>">
    <div class="form-grid">
      <div class="form-group"><label for="lecturer_q">Nama Dosen <span class="req">*</span></label>
        <div class="picker" data-lecturer-picker data-url="<?= e(url('taruna/lecturers')) ?>">
          <input type="text" id="lecturer_q" value="<?= e($lecturer) ?>" maxlength="120" required autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="lecturer_list" placeholder="Ketik untuk mencari nama dosen">
          <input type="hidden" name="lecturer_id" value="<?= (int) $lecturerId ?>">
          <ul id="lecturer_list" class="picker-list" role="listbox" hidden></ul>
        </div>
        <div class="hint">Cari lalu pilih nama dosen dari daftar. Bila nama tidak ada, hubungi admin.</div></div>
      <div class="form-group"><label for="course">Mata Kuliah <span class="req">*</span></label>
        <input type="text" id="course" name="course" value="<?= e($course) ?>" maxlength="150" required placeholder="Contoh: Sistem Informasi Manajemen"></div>
    </div>
    <div class="form-group"><label for="campus">Kampus <span class="req">*</span></label>
      <?php if ($campusFixed): ?><input type="hidden" name="campus" value="<?= e($campus) ?>"><input type="text" value="<?= e($campus) ?>" readonly>
      <div class="hint">Ruang <?= e($room['name']) ?> berada di <?= e($campus) ?>.</div><?php else: ?>
      <select id="campus" name="campus" required>
        <option value="">— Pilih kampus —</option>
        <?php foreach (campus_options() as $c): ?><option value="<?= e($c) ?>" <?= $campus === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select><?php endif; ?></div>
    <div class="form-group">
      <label class="check"><input type="checkbox" id="combined" name="combined" value="1" data-combined-toggle <?= $combined ? 'checked' : '' ?>> <strong>Kelas gabungan</strong></label>
      <div class="hint">Centang bila kelas ini digabung dengan program studi/semester lain.</div>
    </div>
    <div class="form-grid" data-combined-box <?= $combined ? '' : 'hidden' ?>>
      <div class="form-group"><label for="combined_program">Program Studi (gabungan) <span class="req">*</span></label>
        <select id="combined_program" name="combined_program" <?= $combined ? 'required' : '' ?>>
          <option value="">— Pilih program studi —</option>
          <?php foreach ($programs as $pg): ?><option value="<?= (int) $pg['id'] ?>" <?= (int) $combProg === (int) $pg['id'] ? 'selected' : '' ?>><?= e($pg['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="combined_semester">Semester (gabungan) <span class="req">*</span></label>
        <select id="combined_semester" name="combined_semester" <?= $combined ? 'required' : '' ?>>
          <option value="">— Pilih semester —</option>
          <?php foreach (semester_options() as $sm): ?><option value="<?= $sm ?>" <?= (int) $combSem === $sm ? 'selected' : '' ?>>Semester <?= $sm ?></option><?php endforeach; ?>
        </select></div>
      <div class="form-group"><label for="combined_class">Kelas (gabungan) <span class="req">*</span></label>
        <?= class_group_select('combined_class', (string) $combClass, (bool) $combined, '— Pilih kelas —') ?></div>
    </div>
    <div class="form-group"><label for="purpose">Keperluan peminjaman <span class="req">*</span></label>
      <input type="text" id="purpose" name="purpose" value="<?= e($purpose) ?>" maxlength="250" required placeholder="Contoh: Belajar kelompok mata kuliah Navigasi"></div>
    <div class="form-group"><label for="participants">Jumlah peserta</label>
      <input type="number" id="participants" name="participants" min="0" max="500" value="<?= $participants > 0 ? $participants : '' ?>" placeholder="Opsional"></div>
    <?php if (setting('auto_approve', '1') !== '1'): ?>
      <div class="alert alert-warning">Booking akan berstatus <strong>menunggu persetujuan</strong> admin.</div>
    <?php endif; ?>
    <div class="flex">
      <button class="btn btn-gold" type="submit">Konfirmasi Booking</button>
      <a class="btn btn-outline" href="<?= e($back) ?>">Kembali</a>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
