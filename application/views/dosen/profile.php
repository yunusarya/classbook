<?= $this->extend('layouts/dosen') ?>
<?= $this->section('content') ?>
<div style="max-width:760px;margin:0 auto">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card" method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <h2>Data Dosen</h2>
    <div class="form-grid">
      <div class="form-group"><label>Nama (beserta gelar)</label><input type="text" value="<?= e($me['name']) ?>" disabled></div>
      <div class="form-group"><label for="username">Username</label><input type="text" id="username" name="username" value="<?= e(oldv('username', (string) $me['username'])) ?>" maxlength="40" required autocapitalize="none"></div>
      <div class="form-group"><label for="whatsapp">Nomor HP / WhatsApp</label><input type="text" id="whatsapp" name="whatsapp" value="<?= e(oldv('whatsapp', wa_display($me['whatsapp'] ?? ''))) ?>" inputmode="tel" required data-wa>
        <div class="hint">Dipakai taruna untuk menghubungi Anda lewat WhatsApp.</div></div>
      <div class="form-group"><label>Login terakhir</label><input type="text" value="<?= e($me['last_login'] ? dt_id($me['last_login']) : '-') ?>" disabled></div>
      <div class="form-group"><label>Jadwal mendatang</label><input type="text" value="<?= (int) $nUpcoming ?> kelas" disabled></div>
      <div class="form-group"><label>Riwayat mengajar</label><input type="text" value="<?= (int) $nHistory ?> kelas" disabled></div>
    </div>
    <p class="hint" style="margin-top:-6px">Nama hanya dapat diubah oleh admin agar jadwal mengajar Anda tetap terhubung.</p>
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
