<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-head"><h2><?= e($m['subject']) ?></h2><div class="flex"><?= meeting_status_badge($m['status']) ?>
  <?php if (can_do('meeting_edit')): ?><a class="btn btn-outline btn-sm" href="<?= e(url('admin/meeting_form?id=' . (int) $m['id'])) ?>">Edit</a><?php endif; ?>
  <a class="btn btn-outline btn-sm" href="<?= e(url('admin/meetings')) ?>">Kembali</a></div></div>
  <dl class="detail-list"><dt>Hari / Tanggal</dt><dd><?= e(tgl_id($m['meet_date'])) ?></dd><dt>Pukul</dt><dd><?= e(hm($m['start_time'])) ?>–<?= e(hm($m['end_time'])) ?> WIB</dd><dt>Tempat</dt><dd><?= e($m['place']) ?></dd>
  <?php if ($m['note']): ?><dt>Keterangan</dt><dd><?= e($m['note']) ?></dd><?php endif; ?></dl></div>
<div class="card"><div class="card-head"><h2><?= count($inv) ?> dosen diundang</h2></div>
<div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Nama Dosen</th><th>Kirim WA</th></tr></thead><tbody>
<?php foreach ($inv as $i => $r): ?><tr><td><?= $i + 1 ?></td><td><?= e($r['lecturer_name']) ?></td><td><?= wa_icon_button($r['whatsapp'] ?? '', meeting_wa_message($m, $r['lecturer_name']), 'WA ke ' . $r['lecturer_name']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="hint">Ikon WA membuka WhatsApp dengan pesan undangan siap kirim. Dosen tanpa nomor WA ditandai “-”; lengkapi di menu Dosen.</p></div>
<?= $this->endSection() ?>
