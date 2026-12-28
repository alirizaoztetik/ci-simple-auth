<?php $this->setVar('title', lang('Auth.welcome')) ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php if (ENVIRONMENT !== 'production'): ?>
    <ul class="small text-body-secondary">
        <li>Demo Admin: admin@test.com | 123</li>
        <li>Demo User: user@test.com | 123</li>
    </ul>
<?php endif ?>

<form action="<?= site_url('login') ?>" method="post" data-ajax-form data-error="<?= esc(lang('Auth.requestFailed'), 'attr') ?>">
    <?= csrf_field() ?>
    <div class="alert d-none" role="alert"></div>
    <div class="form-floating mb-3">
        <input type="email" class="form-control" id="user_email" name="user_email" placeholder="" autocomplete="username" required autofocus>
        <label for="user_email"><?= lang('Auth.email') ?></label>
    </div>
    <div class="form-floating mb-3">
        <input type="password" class="form-control" id="user_password" name="user_password" placeholder="" autocomplete="current-password" required>
        <label for="user_password"><?= lang('Auth.password') ?></label>
    </div>
    <button class="btn btn-primary w-100" type="submit"><?= lang('Auth.login') ?> <i class="fa-solid fa-right-to-bracket ms-1"></i></button>
</form>

<a class="btn btn-outline-secondary w-100 mt-3" href="<?= site_url('docs') ?>"><?= lang('Auth.documents') ?></a>
<?= $this->endSection() ?>
