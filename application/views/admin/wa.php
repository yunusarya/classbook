<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="card">
  <h2>Notifikasi WhatsApp otomatis ke dosen</h2>
  <p>Setiap taruna selesai booking dan nama dosen ada di daftar dosen dengan nomor HP terisi, ClassBook mengirim pesan template WhatsApp ke dosen tersebut (Meta WhatsApp Cloud API).</p>
  <div class="flex" style="gap:10px;flex-wrap:wrap">
    <span class="badge badge-<?= $enabled ? 'ok' : 'warn' ?>"><?= $enabled ? 'Aktif' : ($configured ? 'Dimatikan (enabled = false)' : 'Belum dikonfigurasi') ?></span>
    <span class="badge badge-muted">30 hari: terkirim <?= (int) $counts['sent'] ?> · gagal <?= (int) $counts['failed'] ?> · dilewati <?= (int) $counts['skip'] ?></span>
    <?php if ($noPhone > 0): ?><span class="badge badge-warn"><?= (int) $noPhone ?> dosen aktif belum punya nomor HP</span><?php endif; ?>
  </div>
</div>

<div class="card">
  <h3>Langkah pengaktifan</h3>
  <ol>
    <li>Di Meta Business Suite &rarr; WhatsApp Manager, buat <strong>template</strong> kategori <em>Utility</em>, bahasa <strong>Indonesian (id)</strong>, nama <code>classbook_booking_dosen</code>, dengan isi persis seperti di bawah, lalu tunggu status <em>Approved</em>.</li>
    <li>Siapkan <strong>Phone number ID</strong> dan <strong>permanent access token</strong> (System User dengan izin <code>whatsapp_business_messaging</code>).</li>
    <li>Isi blok <code>wa_cloud</code> di <code>application/config/local.php</code> (contoh ada di <code>local.php.example</code>) dan set <code>'enabled' =&gt; true</code>.</li>
    <li>Kirim pesan uji di bawah, lalu pastikan nomor HP dosen sudah terisi (menu Dosen).</li>
  </ol>
  <h4>Isi template (body)</h4>
  <pre style="white-space:pre-wrap;background:#f6f4ec;padding:12px;border-radius:8px">Yth. {{1}}, ruang kelas telah dipesan untuk perkuliahan Bapak/Ibu melalui AMNI ClassBook.

Mata kuliah: {{2}}
Ruang: {{3}}
Tanggal: {{4}}
Jam: {{5}}
Ketua kelas: {{6}} (NIM {{7}})

Terima kasih.</pre>
  <p class="hint">Urutan variabel harus sama: 1 nama dosen, 2 mata kuliah, 3 ruang (kampus), 4 tanggal, 5 jam, 6 nama ketua kelas, 7 NIM. Nama template aktif: <strong><?= e($template ?: '-') ?></strong> (bahasa <?= e($lang) ?>).</p>
  <h4>Template reset password taruna (opsional)</h4>
  <p>Agar taruna dapat mereset password sendiri lewat WhatsApp (menu <em>Lupa password?</em> di halaman login), buat template kedua, kategori <em>Utility</em> atau <em>Authentication</em>, bahasa Indonesian (id), nama <code><?= e($resetTemplate ?: 'classbook_reset_password') ?></code>:</p>
  <pre>Halo {{1}}, kami menerima permintaan reset password akun AMNI ClassBook Anda. Buka tautan berikut untuk membuat password baru (berlaku 30 menit): {{2}} Abaikan pesan ini bila Anda tidak memintanya. Pesan ini dikirim otomatis oleh Aplikasi ClassBook UNIMAR AMNI.</pre>
  <p class="hint">Variabel: 1 nama taruna, 2 tautan reset. Isi <code>'reset_template' =&gt; ''</code> pada local.php untuk menonaktifkan fitur ini.</p>
</div>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="test">
  <h3>Kirim pesan uji</h3>
  <div class="flex"><input type="text" name="to" placeholder="08xxxxxxxxxx" inputmode="tel" style="max-width:220px" required><button class="btn btn-gold" type="submit">Kirim uji</button></div>
  <p class="hint">Penerima uji harus nomor WhatsApp aktif. Selama akun WhatsApp Business masih mode uji, nomor penerima harus didaftarkan dulu di Meta.</p>
</form>

<div class="card">
  <h3>Log pengiriman (50 terakhir)</h3>
  <?php if (!$rows): ?><div class="empty">Belum ada pengiriman.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Dosen</th><th>No. tujuan</th><th>Status</th><th>Keterangan</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="nowrap"><?= e(dt_id($r['created_at'])) ?></td><td><?= e($r['lecturer_name'] ?: '-') ?></td><td><?= e($r['to_number'] ?: '-') ?></td>
      <td><span class="badge badge-<?= $r['status'] === 'sent' ? 'ok' : ($r['status'] === 'failed' ? 'danger' : 'muted') ?>"><?= $r['status'] === 'sent' ? 'Terkirim' : ($r['status'] === 'failed' ? 'Gagal' : 'Dilewati') ?></span></td>
      <td><small><?= e($r['detail']) ?></small></td>
      <td><?php if ($r['booking_id'] && $r['status'] !== 'sent'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><input type="hidden" name="booking_id" value="<?= (int) $r['booking_id'] ?>"><button class="btn btn-outline btn-sm">Kirim ulang</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
