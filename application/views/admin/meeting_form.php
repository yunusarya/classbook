<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php if ($errors): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php $pickerRow = static function (string $name, string $lid): string {
    return '<div class="inv-row"><div class="picker" data-picker data-keep data-ctx="meetform" data-url="' . e(url('admin/lookup/lecturers')) . '" data-empty="Dosen tidak ditemukan di daftar dosen.">'
        . '<input type="text" name="inv_q[]" value="' . e($name) . '" maxlength="120" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="Ketik nama dosen yang diundang" data-msg="Pilih nama dosen dari daftar.">'
        . '<input type="hidden" name="inv_id[]" value="' . e($lid) . '"><ul class="picker-list" role="listbox" hidden></ul></div>'
        . '<button type="button" class="btn btn-outline btn-sm" data-remove-row title="Hapus dosen ini" aria-label="Hapus dosen ini">&times;</button></div>';
}; ?>
<form class="card" id="meetform" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="form-group"><label for="subject">Perihal Undangan</label><textarea id="subject" name="subject" rows="2" maxlength="300" required><?= e($val['subject']) ?></textarea></div>
  <div class="form-group"><label for="place">Tempat</label><input type="text" id="place" name="place" value="<?= e($val['place']) ?>" maxlength="200" required placeholder="Contoh: Ruang Rapat Lantai 2"></div>
  <div class="grid grid-3">
    <div class="form-group"><label for="meet_date">Tanggal (hari otomatis)</label><span data-ctx-field="meet_date"><?= dmy_input('meet_date', (string) $val['meet_date'], 'meet_date') ?></span><small class="hint" id="meet_day"><?= e(tgl_id((string) $val['meet_date'])) ?></small></div>
    <div class="form-group"><label>Jam Mulai</label><span data-ctx-field="start_time"><?= exam_time_select('start_time', hm($val['start_time'])) ?></span></div>
    <div class="form-group"><label>Jam Selesai</label><span data-ctx-field="end_time"><?= exam_time_select('end_time', hm($val['end_time'])) ?></span></div>
  </div>
  <div class="form-group"><label>Dosen yang Diundang</label>
    <p class="hint">Ketik nama lalu pilih dari daftar. Dosen yang sedang mengajar, menguji, atau sudah diundang rapat lain pada jam tersebut tampil abu-abu dan tidak dapat dipilih. Ubah tanggal/jam lebih dulu agar daftar akurat.</p>
    <div id="inv-rows"><?php if ($rows): foreach ($rows as $r): echo $pickerRow($r['lecturer_name'], (string) $r['lecturer_id']); endforeach; else: echo $pickerRow('', ''); endif; ?></div>
    <template id="inv-tpl"><?= $pickerRow('', '') ?></template>
    <button type="button" class="btn btn-outline btn-sm" data-add-invitee>&#43; Tambah Dosen</button></div>
  <div class="form-group"><label for="note">Keterangan (opsional)</label><input type="text" id="note" name="note" value="<?= e($val['note']) ?>" maxlength="300"></div>
  <?php if ($id > 0): ?><div class="form-group"><label for="status">Status</label><select id="status" name="status"><?php foreach (MeetingModel::STATUSES as $k => $l): ?><option value="<?= e($k) ?>" <?= $val['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <?php else: ?><input type="hidden" name="status" value="terjadwal"><?php endif; ?>
  <div class="flex"><button class="btn btn-gold" type="submit">Simpan Undangan</button><a class="btn btn-outline" href="<?= e(url('admin/meetings')) ?>">Batal</a></div>
</form>
<?= $this->endSection() ?>
