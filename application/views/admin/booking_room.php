<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= room_change_form($b, $free, 'admin/bookings') ?>
<?= $this->endSection() ?>
