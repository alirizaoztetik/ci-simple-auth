<?php $this->setVar('title', lang('Auth.dashboard')) ?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<nav class="navbar navbar-expand bg-brand" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('/') ?>"><i class="fa-solid fa-user-shield me-2"></i>CI Simple Auth</a>
        <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="<?= site_url('docs') ?>"><?= lang('Auth.documents') ?></a></li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-circle-user me-1"></i><?= esc($user['user_name'] . ' ' . $user['user_surname']) ?>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <form action="<?= site_url('logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="dropdown-item" type="submit"><i class="fa-solid fa-right-from-bracket me-2"></i><?= lang('Auth.logout') ?></button>
                    </form>
                </div>
            </li>
        </ul>
    </div>
</nav>

<main class="container py-4">
    <h1 class="h3 mb-4"><?= lang('Auth.dashboard') ?></h1>
    <div class="alert alert-success"><?= esc(lang('Auth.loggedInAs', [$user['user_email']])) ?></div>

    <?php if ($daysLeft !== null): ?>
        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3"><?= lang('Auth.licenseType') ?></dt>
                    <dd class="col-sm-9"><?= lang($user['license_type'] === \App\Models\LicenseModel::TYPE_DEMO ? 'Auth.demo' : 'Auth.license') ?></dd>
                    <dt class="col-sm-3"><?= lang('Auth.startDate') ?></dt>
                    <dd class="col-sm-9"><?= date('d.m.Y', strtotime($user['license_start_date'])) ?></dd>
                    <dt class="col-sm-3"><?= lang('Auth.endDate') ?></dt>
                    <dd class="col-sm-9"><?= date('d.m.Y', strtotime($user['license_end_date'])) ?></dd>
                    <dt class="col-sm-3"><?= lang('Auth.daysLeft') ?></dt>
                    <dd class="col-sm-9 mb-0">
                        <?= match (true) {
                            $daysLeft < 0   => lang('Auth.expired'),
                            $daysLeft === 0 => lang('Auth.lastDay'),
                            default         => $daysLeft,
                        } ?>
                    </dd>
                </dl>
            </div>
        </div>
    <?php endif ?>
</main>
<?= $this->endSection() ?>
