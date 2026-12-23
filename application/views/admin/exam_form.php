<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php if ($errors): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="card" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="grid grid-2">
    <div class="form-group"><label for="student_name">Nama Mahasiswa</label><input type="text" id="student_name" name="student_name" value="<?= e($val['student_name']) ?>" maxlength="120" required></div>
    <div class="form-group"><label for="nim">NIM</label><input type="text" id="nim" name="nim" value="<?= e($val['nim']) ?>" maxlength="30" required></div>
    <div class="form-group"><label for="student_wa">No. WhatsApp Mahasiswa (opsional)</label><input type="text" id="student_wa" name="student_wa" value="<?= e($val['student_wa']) ?>" maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx; kosong = diambil dari data taruna bila NIM terdaftar"></div>
  </div>
  <div class="form-group"><label>Program Studi</label><div class="pills">
    <?php foreach ($programs as $p): ?><label><input type="radio" name="program_id" value="<?= (int) $p['id'] ?>" <?= (int) $val['program_id'] === (int) $p['id'] ? 'checked' : '' ?> required><span><?= e($p['name']) ?></span></label><?php endforeach; ?></div></div>
  <div class="form-group"><label for="title">Judul</label><textarea id="title" name="title" rows="3" maxlength="400" required><?= e($val['title']) ?></textarea></div>
  <div class="form-group"><label>Ruang Ujian</label><div class="pills">
    <?php foreach (ExamModel::ROOMS as $k => $l): ?><label><input type="radio" name="room" value="<?= $k ?>" <?= (int) $val['room'] === $k ? 'checked' : '' ?> required><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
  <div class="grid grid-3">
    <div class="form-group"><label for="exam_date">Tanggal</label><?= dmy_input('exam_date', (string) $val['exam_date'], 'exam_date') ?></div>
    <div class="form-group"><label>Jam Mulai</label><?= exam_time_select('start_time', hm($val['start_time'])) ?></div>
    <div class="form-group"><label>Jam Selesai</label><?= exam_time_select('end_time', hm($val['end_time'])) ?></div>
  </div>
  <p class="hint">Jam dipilih per 15 menit. Tidak ada batas durasi.</p>
  <div class="grid grid-3">
  <?php foreach (array(1 => true, 2 => true, 3 => true) as $n => $req): ?>
    <div class="form-group"><label for="ex<?= $n ?>_q">Dosen Penguji <?= $n ?><?= $req ? '' : ' (opsional)' ?></label>
      <div class="picker" data-picker data-keep data-url="<?= e(url('admin/lookup/lecturers')) ?>" data-empty="Dosen tidak ditemukan di daftar dosen.">
        <input type="text" id="ex<?= $n ?>_q" name="ex<?= $n ?>_q" value="<?= e($val['ex' . $n . '_name']) ?>" maxlength="120" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="ex<?= $n ?>_list" placeholder="Ketik untuk mencari dosen" <?= $req ? 'required' : '' ?> data-msg="Pilih nama dosen dari daftar.">
        <input type="hidden" name="ex<?= $n ?>_id" value="<?= e($val['ex' . $n . '_id']) ?>">
        <ul id="ex<?= $n ?>_list" class="picker-list" role="listbox" hidden></ul>
      </div></div>
  <?php endforeach; ?></div>
  <?php if ($id > 0): ?><div class="form-group"><label for="status">Status</label><select id="status" name="status"><?php foreach (ExamModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $val['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <?php else: ?><input type="hidden" name="status" value="terjadwal"><?php endif; ?>
  <div class="flex"><button class="btn btn-gold" type="submit">Simpan Jadwal Ujian</button><a class="btn btn-outline" href="<?= e(url('admin/exams')) ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
