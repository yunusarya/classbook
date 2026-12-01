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
<?= flash_render() ?>
<?= $this->renderSection('content') ?>
</main>
<footer class="site-foot">&copy; <?= date('Y') ?> <?= e(setting('institution', 'Universitas Maritim AMNI')) ?> &middot; <?= e(setting('app_name', 'AMNI ClassBook')) ?></footer>
<?= $this->include('layouts/_scripts') ?>
</body></html>
