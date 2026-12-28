<?php $this->setVar('bodyClass', 'bg-brand') ?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<main class="container py-5">
    <div class="card border-0 shadow-lg overflow-hidden mx-auto auth-card">
        <div class="row g-0">
            <div class="col-lg-6 d-none d-lg-flex align-items-center p-5 bg-body-tertiary">
                <img class="img-fluid" src="<?= base_url('assets/img/undraw_posting_photo.svg') ?>" alt="">
            </div>
            <div class="col-lg-6 p-5">
                <h1 class="h4 text-center mb-4"><?= esc($title) ?></h1>
                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </div>
</main>
<?= $this->endSection() ?>
