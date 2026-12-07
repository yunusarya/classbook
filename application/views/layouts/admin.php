<?php $admin = CbAuth::admin(); $active = $active ?? ''; $app = (string) setting('app_name', 'AMNI ClassBook'); ?>
<?= $this->include('layouts/_head') ?>
<body class="area-admin">
<div class="shell"><aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= e(url(Roles::landing(Roles::current()))) ?>"><?= logo_html(38) ?><span><strong><?= e($app) ?></strong><small><?= Roles::current() === 'admin' ? 'Panel Admin' : e(Roles::label(Roles::current())) ?></small></span></a>
  <nav class="side-nav">
  <?php foreach (nav_items('admin') as $it): ?>
    <?php if ($it[0] === '_sep'): ?><div class="side-sep"><?= e($it[2]) ?></div>
    <?php else: ?><a href="<?= e(url($it[1])) ?>" class="<?= $active === $it[0] ? 'active' : '' ?>"><?= e($it[2]) ?></a><?php endif; ?>
  <?php endforeach; ?>
  </nav>
  <div class="side-foot"><div class="who"><?= e($admin['name'] ?? '') ?><small>@<?= e($admin['username'] ?? '') ?></small></div>
    <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-outline-light btn-sm">Keluar</button></form></div>
</aside>
<div class="main"><header class="topbar"><button class="nav-toggle" type="button" data-toggle-sidebar aria-label="Menu">&#9776;</button><h1 class="page-title"><?= e($title ?? '') ?></h1></header>
<main class="content">
<?= flash_render() ?>
<?= $this->renderSection('content') ?>
</main>
<footer class="site-foot">&copy; <?= date('Y') ?> <?= e(setting('institution', 'Universitas Maritim AMNI')) ?> &middot; <?= e($app) ?></footer>
</div></div>
<?= $this->include('layouts/_scripts') ?>
</body></html>
