<?= $this->include('layouts/_head') ?>
<body class="area-public">
<main class="auth-wrap">
<?= $this->renderSection('content') ?>
</main>
<footer class="site-foot">&copy; <?= date('Y') ?> <?= e(setting('institution', 'Universitas Maritim AMNI')) ?> &middot; <?= e(setting('app_name', 'AMNI ClassBook')) ?></footer>
<?= $this->include('layouts/_scripts') ?>
</body></html>
