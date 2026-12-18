<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<div class="tabs">
  <a href="<?= e(url('taruna/my.php')) ?>" class="<?= $tab === 'upcoming' ? 'active' : '' ?>">Mendatang</a>
  <a href="<?= e(url('taruna/my.php?tab=history')) ?>" class="<?= $tab === 'history' ? 'active' : '' ?>">Riwayat</a>
</div>
<div class="card">
  <?php if (!$rows): ?>
    <div class="empty"><?= $tab === 'upcoming' ? 'Tidak ada booking mendatang.' : 'Belum ada riwayat booking.' ?></div>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Kode</th><th>Ruang</th><th>Tanggal</th><th>Jam</th><th>Mata Kuliah / Dosen</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $b): ?>
        <tr>
          <td><a href="<?= e(url('taruna/ticket/' . $b['code'])) ?>"><strong><?= e($b['code']) ?></strong></a></td>
          <td><?= e($b['room_name']) ?></td>
          <td><?= e(tgl_id($b['booking_date'])) ?></td>
          <td class="nowrap"><?= e(hm($b['start_time'])) ?>–<?= e(hm($b['end_time'])) ?></td>
          <td><?= e($b['course_name'] ?: str_cut($b['purpose'], 60)) ?><?= $b['lecturer_name'] ? '<br><small>' . e($b['lecturer_name']) . '</small> ' . wa_lecturer_button($b) : '' ?><?= combined_badge($b) ?></td>
          <td><?= status_badge($b['status']) ?></td>
          <td class="actions">
            <a class="btn btn-outline btn-sm" href="<?= e(url('taruna/ticket/' . $b['code'])) ?>">Tiket</a>
            <?php if ($b['status'] === 'approved' && $b['booking_date'] <= date('Y-m-d') && $b['booking_date'] >= date('Y-m-d', strtotime('-14 days'))): ?><a class="btn btn-outline btn-sm" href="<?= e(url('taruna/report?code=' . $b['code'])) ?>">Lapor Kerusakan</a><?php endif; ?>
            <?php if ((int) $b['taruna_id'] !== (int) $me['id']): ?><small class="hint">Anggota kelas gabungan</small><?php elseif (BookingService::tarunaCanCancel($b)): ?>
              <a class="btn btn-outline btn-sm" href="<?= e(url('taruna/room?id=' . (int) $b['id'])) ?>">Ganti Ruang</a>
              <form method="post" data-confirm="Batalkan booking <?= e($b['code']) ?>?">
                <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Batalkan</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?= pager_html($pg) ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
