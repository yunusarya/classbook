<?= $this->extend('layouts/taruna') ?>
<?= $this->section('content') ?>
<?= booking_detail_html($b, 'taruna', $me) ?>
<?= $this->endSection() ?>
