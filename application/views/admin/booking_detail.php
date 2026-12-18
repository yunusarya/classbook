<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= booking_detail_html($b, 'admin') ?>
<?= $this->endSection() ?>
