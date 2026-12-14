<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div class="ticket">
  <div class="ticket-top">
    <div><h2><?= e(setting('app_name', 'AMNI ClassBook')) ?></h2><small style="color:#cdd8ec">Tiket peminjaman ruang kelas</small></div>
    <?= status_badge($b['status']) ?>
  </div>
  <div class="ticket-code"><?= e($b['code']) ?></div>
  <div class="ticket-body">
    <dl class="kv">
      <dt>Ruang</dt><dd><?= e($b['room_name']) ?><?= $b['floor'] !== null ? ' · Lantai ' . (int) $b['floor'] : '' ?></dd>
      <dt>Tanggal</dt><dd><?= e(tgl_id($b['booking_date'])) ?></dd>
      <dt>Jam</dt><dd><?= e(hm($b['start_time'])) ?> – <?= e(hm($b['end_time'])) ?> (<?= e(fmt_hours(hours_between($b['start_time'], $b['end_time']))) ?> jam)</dd>
      <dt>Kampus</dt><dd><?= e($b['campus'] ?: '-') ?></dd>
      <dt>Nama Dosen</dt><dd><?= e($b['lecturer_name'] ?: '-') ?></dd>
      <dt>Mata Kuliah</dt><dd><?= e($b['course_name'] ?: '-') ?></dd>
      <?php if (! empty($b['is_combined'])): ?><dt>Kelas Gabungan</dt><dd><?= e($b['combined_label']) ?><?= combined_accounts($b) ?></dd><?php endif; ?>
      <dt>Keperluan</dt><dd><?= e($b['purpose']) ?></dd>
      <?php if ($b['participants']): ?><dt>Peserta</dt><dd><?= (int) $b['participants'] ?> orang</dd><?php endif; ?>
      <dt>Peminjam</dt><dd><?= e($b['taruna_name']) ?><?= (int) $b['taruna_id'] !== (int) $me['id'] ? ' <small>(pemesan; tiket Anda sebagai anggota kelas gabungan)</small>' : '' ?></dd>
      <dt>NIM</dt><dd><?= e($b['nim']) ?></dd>
      <dt>Program Studi / Kelas / Semester</dt><dd><?= e($b['program_name'] ?: '-') ?> / <?= e($b['class_group'] ?: '-') ?> / <?= (int) $b['semester'] ?></dd>
      <dt>WhatsApp</dt><dd><?= e(wa_display($me['whatsapp'])) ?></dd>
      <?php foreach ($fields as $f): if (($fv[(int) $f['id']] ?? '') === '') { continue; } ?>
        <dt><?= e($f['label']) ?></dt><dd><?= e($fv[(int) $f['id']]) ?></dd>
      <?php endforeach; ?>
      <?php if ($b['admin_note']): ?><dt>Catatan admin</dt><dd><?= e($b['admin_note']) ?></dd><?php endif; ?>
      <dt>Dipesan pada</dt><dd><?= e(dt_id($b['created_at'])) ?></dd>
    </dl>
    <?php if (!empty($b['lecturer_name']) && in_array($b['status'], ['pending', 'approved'], true)): ?>
      <div class="card" style="background:#f3faf5;border-color:#25D366;margin:14px 0">
        <strong>Beritahu dosen lewat WhatsApp</strong>
        <?php if (!empty($b['lecturer_wa'])): ?>
          <p class="hint" style="margin:6px 0 10px">Pesan sudah terisi (matkul, prodi, ruang, jam). Tekan tombol, lalu kirim dari WhatsApp Anda.</p>
          <a class="btn btn-gold" href="<?= e(wa_link($b['lecturer_wa'], wa_lecturer_message($b, $me))) ?>" target="_blank" rel="noopener noreferrer">Kirim WA ke <?= e($b['lecturer_name']) ?></a>
        <?php else: ?>
          <p class="hint" style="margin:6px 0 0">Nomor WhatsApp <?= e($b['lecturer_name']) ?> belum terdaftar. Hubungi admin agar nomornya dilengkapi.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?= wa_admin_button($me, 'terkait booking ' . $b['code'] . ' (' . $b['room_name'] . ', ' . tgl_pendek($b['booking_date']) . ' pukul ' . hm($b['start_time']) . '–' . hm($b['end_time']) . ')', 'Tanya Admin via WhatsApp') ?>
    <?php if ($b['status'] === 'pending'): ?>
      <div class="alert alert-warning mt">Booking menunggu persetujuan admin. Cek statusnya di menu Booking Saya.</div>
    <?php elseif ($b['status'] === 'approved'): ?>
      <p class="hint mt">Tunjukkan kode ini kepada petugas bila diminta. Ruang yang tidak dipakai mohon dibatalkan agar dapat digunakan taruna lain.</p>
    <?php endif; ?>
    <div class="flex mt no-print">
      <button class="btn btn-outline" type="button" data-print>Cetak Tiket</button>
      <a class="btn btn-outline" href="<?= e(url('taruna/my.php')) ?>">Booking Saya</a>
      <?php if ($b['status'] === 'approved' && $b['booking_date'] <= date('Y-m-d') && $b['booking_date'] >= date('Y-m-d', strtotime('-14 days'))): ?><a class="btn btn-outline" href="<?= e(url('taruna/report?code=' . $b['code'])) ?>">Lapor Kerusakan</a><?php endif; ?>
      <a class="btn btn-gold" href="<?= e(url('taruna/index.php')) ?>">Pesan Lagi</a>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
