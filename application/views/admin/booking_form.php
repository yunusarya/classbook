<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div style="max-width:760px">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form class="card" method="post">
    <?= csrf_field() ?>
    <?php if ($booking): ?>
      <div class="summary-box mb"><strong><?= e($booking['taruna_name']) ?></strong> · <?= e($booking['nim']) ?>
        <a class="btn btn-outline btn-sm" style="float:right" href="<?= e(url('admin/taruna_form.php?id=' . (int) $booking['taruna_id'])) ?>">Edit data taruna</a></div>
    <?php else: ?>
      <div class="form-group"><label for="taruna_q">Nama taruna peminjam <span class="req">*</span></label>
        <div class="picker" data-picker data-url="<?= e(url('admin/lookup/taruna')) ?>" data-empty="Taruna tidak ditemukan.">
          <input type="text" id="taruna_q" name="taruna_q" value="<?= e($val['taruna_label']) ?>" required autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="taruna_list" placeholder="Ketik nama atau NIM taruna" data-msg="Pilih nama taruna dari daftar.">
          <input type="hidden" name="taruna_id" value="<?= e($val['taruna_id']) ?>">
          <ul id="taruna_list" class="picker-list" role="listbox" hidden></ul>
        </div>
        <div class="hint">Ketik nama atau NIM, lalu pilih dari daftar taruna yang sudah terdaftar. Belum ada? <a href="<?= e(url('admin/taruna_form.php')) ?>">Tambah taruna</a>.</div></div>
    <?php endif; ?>
    <div class="form-grid">
      <div class="form-group"><label for="room_id">Ruang <span class="req">*</span></label>
        <select id="room_id" name="room_id" required><option value="">— Pilih ruang —</option>
          <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (string) $val['room_id'] === (string) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?><?= $r['campus'] ? ' · ' . e($r['campus']) : '' ?><?= $r['is_active'] ? '' : ' (nonaktif)' ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label for="date">Tanggal <span class="req">*</span></label><input type="date" id="date" name="date" value="<?= e($val['date']) ?>" required></div>
      <div class="form-group"><label for="start">Jam mulai (24 jam) <span class="req">*</span></label><?= hour24_select('start', (string) $val['start'], 'start') ?></div>
      <div class="form-group"><label for="end">Jam selesai (24 jam) <span class="req">*</span></label><?= hour24_select('end', (string) $val['end'], 'end') ?></div>
    </div>
    <div class="form-grid">
      <div class="form-group"><label for="lecturer_q">Nama Dosen</label>
        <div class="picker" data-picker data-keep data-url="<?= e(url('admin/lookup/lecturers')) ?>" data-empty="Dosen tidak ditemukan di daftar dosen.">
          <input type="text" id="lecturer_q" name="lecturer_q" value="<?= e($val['lecturer']) ?>" maxlength="120" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="lecturer_list" placeholder="Ketik untuk mencari nama dosen" data-msg="Pilih nama dosen dari daftar.">
          <input type="hidden" name="lecturer_id" value="<?= e($val['lecturer_id']) ?>">
          <ul id="lecturer_list" class="picker-list" role="listbox" hidden></ul>
        </div></div>
      <div class="form-group"><label for="course">Mata Kuliah</label><input type="text" id="course" name="course" value="<?= e($val['course']) ?>" maxlength="150"></div>
    </div>
    <div class="form-group"><label for="campus">Kampus</label>
      <select id="campus" name="campus"><option value="">— Belum dipilih —</option>
        <?php foreach (array_unique(array_merge(campus_options(), $val['campus'] !== '' ? [$val['campus']] : [])) as $c): ?><option value="<?= e($c) ?>" <?= $val['campus'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select></div>
    <div class="form-group">
      <label class="check"><input type="checkbox" id="combined" name="combined" value="1" data-combined-toggle <?= $combined ? 'checked' : '' ?>> <strong>Kelas gabungan</strong></label>
      <div class="hint">Centang bila kelas ini digabung dengan program studi/semester lain.</div>
    </div>
    <div data-combined-box <?= $combined ? '' : 'hidden' ?>>
      <div class="hint" style="margin-bottom:6px">Isi <strong>2 sampai 4 kelas</strong> yang digabung. Tiap baris: Program Studi, Semester, dan Kelas (A–G).</div>
      <?php for ($i = 0; $i < 4; $i++): $it = $combItems[$i] ?? ['program' => 0, 'semester' => 0, 'class' => '']; $shown = $i < 2 || ($combined && isset($combItems[$i])); ?>
      <div class="form-grid combined-row" data-combined-row <?= $shown ? '' : 'hidden' ?>>
        <div class="form-group"><label>Kelas gabungan <?= $i + 1 ?> – Program Studi <?= $i < 2 ? '<span class="req">*</span>' : '' ?></label>
          <select name="combined_program[]" data-cb-field>
            <option value="">— Pilih program studi —</option>
            <?php foreach ($programs as $pg): ?><option value="<?= (int) $pg['id'] ?>" <?= (int) $it['program'] === (int) $pg['id'] ? 'selected' : '' ?>><?= e($pg['name']) ?></option><?php endforeach; ?>
          </select></div>
        <div class="form-group"><label>Semester</label>
          <select name="combined_semester[]" data-cb-field>
            <option value="">— Pilih semester —</option>
            <?php foreach (semester_options() as $sm): ?><option value="<?= $sm ?>" <?= (int) $it['semester'] === $sm ? 'selected' : '' ?>>Semester <?= $sm ?></option><?php endforeach; ?>
          </select></div>
        <div class="form-group"><label>Kelas</label>
          <select name="combined_class[]" data-cb-field>
            <option value="">— Pilih kelas —</option>
            <?php foreach (class_group_options() as $g): ?><option value="<?= $g ?>" <?= $it['class'] === $g ? 'selected' : '' ?>>Kelas <?= $g ?></option><?php endforeach; ?>
          </select></div>
      </div>
      <?php endfor; ?>
      <div class="flex" style="gap:8px;margin-bottom:8px">
        <button type="button" class="btn btn-outline btn-sm" data-combined-add>+ Tambah kelas</button>
        <button type="button" class="btn btn-outline btn-sm" data-combined-del>− Kurangi</button>
      </div>
    </div>
    <div class="form-group"><label for="purpose">Keperluan <span class="req">*</span></label><input type="text" id="purpose" name="purpose" value="<?= e($val['purpose']) ?>" maxlength="250" required></div>
    <div class="form-grid">
      <div class="form-group"><label for="participants">Jumlah peserta</label><input type="number" id="participants" name="participants" min="0" value="<?= e($val['participants']) ?>"></div>
      <div class="form-group"><label for="status">Status</label>
        <select id="status" name="status"><?php foreach (['approved', 'pending', 'rejected', 'cancelled', 'selesai'] as $s): ?>
          <option value="<?= $s ?>" <?= $val['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-group"><label for="admin_note">Catatan admin (terlihat oleh taruna)</label><input type="text" id="admin_note" name="admin_note" value="<?= e($val['admin_note']) ?>" maxlength="250"></div>
    <p class="hint">Sebagai admin Anda dapat membuat booking pada <strong>tanggal dan jam yang sudah lewat</strong> (pencatatan mundur), serta di luar jam operasional atau batas durasi. Booking yang jamnya sudah lewat otomatis berstatus <em>Selesai</em> dan tidak mengirim WA ke dosen. Bentrok dengan booking lain tetap tidak diizinkan.</p>
    <div class="flex"><button class="btn btn-gold" type="submit">Simpan</button><a class="btn btn-outline" href="<?= e(url('admin/bookings.php')) ?>">Batal</a></div>
  </form>
</div>
<?= $this->endSection() ?>
