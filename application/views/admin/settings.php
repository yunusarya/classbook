<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $g = static function ($k, $d = '') use ($s) { return is_post() && posted($k) ? oldv($k) : (string) ($s[$k] ?? $d); }; ?>
<div style="max-width:820px">
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="card">
    <h2>Umum</h2>
    <div class="form-grid">
      <div class="form-group"><label>Nama aplikasi</label><input type="text" name="app_name" value="<?= e($g('app_name', 'AMNI ClassBook')) ?>" required></div>
      <div class="form-group"><label>Nama institusi</label><input type="text" name="institution" value="<?= e($g('institution')) ?>"></div>
      <div class="form-group"><label>WhatsApp admin (opsional)</label><input type="text" name="admin_wa" value="<?= e($adminWaValue) ?>" data-wa></div>
    </div>
    <div class="form-group"><label>Pengumuman (tampil di halaman taruna)</label><input type="text" name="announcement" value="<?= e($g('announcement')) ?>" maxlength="250" placeholder="Kosongkan bila tidak ada"></div>
    <div class="form-group"><label>Pesan awal WhatsApp ke taruna</label>
      <input type="text" name="wa_template" value="<?= e($g('wa_template', wa_default_template())) ?>" maxlength="500">
      <div class="hint">Terisi otomatis saat admin menekan ikon WhatsApp di Data Taruna. Dapat memakai {nama}, {nim}, {kelas}, dan {semester}.</div></div>
  </div>
  <div class="card">
    <h2>Pilihan kampus pada form booking</h2>
    <div class="form-group"><label for="campus_options">Daftar kampus (satu pilihan per baris)</label>
      <textarea id="campus_options" name="campus_options" rows="3"><?= e(is_post() ? oldv('campus_options') : implode("\n", campus_options())) ?></textarea>
      <div class="hint">Standar: Kampus 1 dan Kampus 2. Mengubah nama di sini tidak mengubah booking lama yang sudah tersimpan.</div></div>
  </div>
  <div class="card">
    <h2>Jam &amp; hari operasional</h2>
    <div class="form-grid">
      <div class="form-group"><label>Jam buka</label><input type="time" name="open_time" value="<?= e($g('open_time', '07:00')) ?>" required></div>
      <div class="form-group"><label>Jam tutup</label><input type="time" name="close_time" value="<?= e($g('close_time', '21:00')) ?>" required></div>
      <div class="form-group"><label>Kelipatan slot jam</label>
        <select name="slot_minutes"><?php foreach ([60 => '60 menit', 30 => '30 menit', 15 => '15 menit'] as $k => $l): ?><option value="<?= $k ?>" <?= (int) $g('slot_minutes', '60') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    </div>
    <label>Hari layanan</label>
    <div class="checks"><?php for ($d = 1; $d <= 7; $d++): ?><label><input type="checkbox" name="open_days[]" value="<?= $d ?>" <?= in_array($d, $selDays, true) ? 'checked' : '' ?>> <?= e(hari_id($d)) ?></label><?php endfor; ?></div>
  </div>
  <div class="card">
    <h2>Aturan booking taruna</h2>
    <div class="form-grid">
      <div class="form-group"><label>Maks. durasi per booking (jam)</label><input type="number" name="max_duration_hours" min="0" value="<?= e($g('max_duration_hours', '4')) ?>"><div class="hint">0 = tanpa batas.</div></div>
      <div class="form-group"><label>Maks. pemesanan ke depan (hari)</label><input type="number" name="max_advance_days" min="0" value="<?= e($g('max_advance_days', '30')) ?>"><div class="hint">0 = tanpa batas.</div></div>
      <div class="form-group"><label>Maks. booking aktif per taruna</label><input type="number" name="max_active_bookings" min="0" value="<?= e($g('max_active_bookings', '3')) ?>"><div class="hint">0 = tanpa batas.</div></div>
    </div>
    <div class="checks">
      <label><input type="checkbox" name="auto_approve" value="1" <?= (is_post() ? posted('auto_approve') : ($s['auto_approve'] ?? '1') === '1') ? 'checked' : '' ?>> Setujui booking otomatis (tanpa menunggu admin)</label>
      <label><input type="checkbox" name="taruna_wa_visible" value="1" <?= (is_post() ? posted('taruna_wa_visible') : ($s['taruna_wa_visible'] ?? '1') === '1') ? 'checked' : '' ?>> Taruna dapat chat WhatsApp ke taruna lain yang sudah booking (ikon WA di Jadwal &amp; hasil pencarian)</label>
      <label><input type="checkbox" name="attendance_required" value="1" <?= (is_post() ? posted('attendance_required') : ($s['attendance_required'] ?? '1') === '1') ? 'checked' : '' ?>> Wajibkan taruna melaporkan kehadiran dosen (Masuk / Tidak masuk / Diganti hari lain) setelah kelas; booking baru ditahan selama ada laporan yang belum diisi</label>
      <label><input type="checkbox" name="allow_registration" value="1" <?= (is_post() ? posted('allow_registration') : ($s['allow_registration'] ?? '1') === '1') ? 'checked' : '' ?>> Izinkan pendaftaran mandiri taruna</label>
    </div>
  </div>
  <button class="btn btn-gold" type="submit">Simpan Pengaturan</button>
</form>
</div>
<?= $this->endSection() ?>
