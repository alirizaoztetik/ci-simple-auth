<?php $this->setVar('title', lang('Auth.enterCode')) ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<p class="text-center text-body-secondary"><?= lang('Auth.enterCodeText') ?></p>

<form action="<?= site_url('login/code') ?>" method="post" data-ajax-form data-error="<?= esc(lang('Auth.requestFailed'), 'attr') ?>">
    <?= csrf_field() ?>
    <div class="alert d-none" role="alert"></div>
    <div class="form-floating mb-3">
        <input type="text" class="form-control" id="user_code" name="user_code" placeholder="" inputmode="numeric" maxlength="<?= $length ?>" autocomplete="one-time-code" required autofocus>
        <label for="user_code"><?= lang('Auth.enterCode') ?></label>
    </div>
    <button class="btn btn-primary w-100" type="submit"><?= lang('Auth.sendCode') ?> <i class="fa-solid fa-lock-open ms-1"></i></button>
</form>

<?= view('countdown', ['seconds' => $seconds]) ?>
<?= $this->endSection() ?>
