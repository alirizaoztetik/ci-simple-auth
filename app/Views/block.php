<?php $this->setVar('title', lang('Auth.pleaseWait')) ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<p class="text-center text-body-secondary"><?= lang('Auth.waitText') ?></p>
<?= view('countdown', ['seconds' => $seconds]) ?>
<?= $this->endSection() ?>
