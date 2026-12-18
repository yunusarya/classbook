<?= $this->extend('layouts/dosen') ?>
<?= $this->section('content') ?>
<?= booking_detail_html($b, 'dosen', $me) ?>
<?= $this->endSection() ?>
