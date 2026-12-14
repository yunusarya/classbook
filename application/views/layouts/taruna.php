<?php $t = CbAuth::taruna(); $active = $active ?? ''; ?>
<?= $this->include('layouts/_head') ?>
<body class="area-taruna">
<header class="topnav"><div class="container topnav-inner">
  <a class="brand" href="<?= e(url('taruna')) ?>"><?= logo_html(36) ?><span><strong><?= e(setting('app_name', 'AMNI ClassBook')) ?></strong></span></a>
  <button class="nav-toggle" type="button" data-toggle-nav aria-label="Menu">&#9776;</button>
  <nav class="top-links" id="topLinks">
    <?php foreach (nav_items('taruna') as $it): ?>
      <a href="<?= e(url($it[1])) ?>" class="<?= $active === $it[0] ? 'active' : '' ?>"><?= e($it[2]) ?></a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit" class="logout">Keluar<?= $t ? ' (' . e($t['nim']) . ')' : '' ?></button></form>
  </nav>
</div></header>
<main class="container content">
<?php if ($t && CbAuth::impersonating()): ?>
<div class="alert alert-warning no-print"><strong>Mode admin:</strong> Anda masuk sebagai <?= e($t['name']) ?> (<?= e($t['nim']) ?>). Booking yang dibuat tercatat atas nama mahasiswa ini.
  <form method="post" action="<?= e(url('exit-admin')) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Kembali ke Admin</button></form></div>
<?php endif; ?>
<?= flash_render() ?>
<?php if ($t && ($pendRep = (new AttendanceModel())->tarunaCountPending((int) $t['id'])) > 0 && ($active ?? '') !== 'attendance'): ?>
<div class="alert alert-warning"><strong>Laporan kehadiran dosen:</strong> <?= (int) $pendRep ?> kelas menunggu laporan Anda (dosen masuk / tidak masuk / diganti hari lain). <a href="<?= e(url('taruna/attendance')) ?>">Isi sekarang &raquo;</a></div>
<?php endif; ?>
<?= $this->renderSection('content') ?>
</main>
<?php if ($t && ($fabHref = wa_admin_link($t)) !== ''): ?>
<a class="wa-fab no-print" href="<?= e($fabHref) ?>" target="_blank" rel="noopener noreferrer" title="Chat WhatsApp ke admin" aria-label="Chat WhatsApp ke admin"><svg viewBox="0 0 32 32" width="34" height="34" aria-hidden="true" focusable="false"><circle cx="16" cy="16" r="16" fill="#25D366"/><path d="M16 6.8a9.2 9.2 0 0 0-7.9 13.9L6.8 25.2l4.6-1.2A9.2 9.2 0 1 0 16 6.8z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/><path d="M12.6 12.2c.3-.6.6-.6.9-.6h.6c.2 0 .4.1.5.4l.8 1.9c.1.3 0 .5-.1.7l-.5.6c-.2.2-.2.4-.1.6.6 1.1 1.5 2 2.7 2.6.2.1.4.1.6-.1l.7-.8c.2-.2.4-.3.7-.2l1.8.8c.3.1.4.3.4.5 0 .8-.5 1.5-1.2 1.9-.7.4-1.6.4-2.4.1-3-1.1-5.3-3.1-6.4-6-.3-.8-.1-1.7.4-2.4z" fill="#fff"/></svg><span>Admin</span></a>
<?php endif; ?>
<footer class="site-foot">&copy; <?= date('Y') ?> <?= e(setting('institution', 'Universitas Maritim AMNI')) ?> &middot; <?= e(setting('app_name', 'AMNI ClassBook')) ?></footer>
<?= $this->include('layouts/_scripts') ?>
</body></html>
