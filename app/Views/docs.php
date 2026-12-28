<?php
$this->setVar('title', 'Documents');
$this->setVar('bodyClass', 'bg-brand');

$features = [
    'Is the account active?' => [
        'setting' => 'checkActive',
        'text'    => 'If the "user_token" field of the user is not empty, the account has not been verified and cannot sign in. Create a token when the user registers, send it by email and empty the field when it is confirmed.',
    ],
    'Device limit and new devices' => [
        'setting' => 'checkDevice',
        'text'    => 'The first device of a user is registered automatically. For every new device (IP address), a security code is sent by email and must be entered in time. A user can register as many devices as "maxDevices".',
    ],
    'Limited login attempts' => [
        'setting' => 'limitAttempts',
        'text'    => 'After "maxAttempts" wrong passwords, the account is locked for "lockMinutes" minutes. The lock is kept in the database, so clearing the cookies does not remove it.',
    ],
    'License or demo' => [
        'setting' => 'checkLicense',
        'text'    => 'Users need a record in the "license" table that has not expired. Admins (user_level = 1) do not need a license.',
    ],
];

$files = [
    'app/Libraries/Authenticator.php' => 'All checks of the login system',
    'app/Config/Auth.php'             => 'Settings: features on / off, limits and durations',
    'app/Controllers/Login.php'       => 'Login, security code, waiting page and logout',
    'app/Filters/AuthFilter.php'      => 'Protects pages that need a login',
    'app/Language'                    => 'Messages in English and Turkish',
    'app/Database'                    => 'Tables and demo accounts',
    'app/Views/emails'                => 'Content of the security code email',
];
?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('body') ?>
<main class="container py-5">
    <div class="card border-0 shadow-lg">
        <div class="card-body p-5">
            <h1 class="h3">CI Simple Auth</h1>
            <p>The controls a login system should have, made with CodeIgniter 4. Requires PHP 8.2 or newer.</p>

            <h2 class="h5 mt-4">Features</h2>
            <div class="accordion" id="features">
                <?php foreach (array_keys($features) as $i => $name): ?>
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#feature-<?= $i ?>" aria-expanded="false" aria-controls="feature-<?= $i ?>"><?= esc($name) ?></button>
                        </h3>
                        <div class="accordion-collapse collapse" id="feature-<?= $i ?>" data-bs-parent="#features">
                            <div class="accordion-body">
                                <p><?= esc($features[$name]['text']) ?></p>
                                Turn it off in <code>.env</code>: <code>auth.<?= $features[$name]['setting'] ?> = false</code>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <h2 class="h5 mt-4">Important files</h2>
            <table class="table">
                <?php foreach ($files as $file => $text): ?>
                    <tr><td><code><?= $file ?></code></td><td><?= $text ?></td></tr>
                <?php endforeach ?>
            </table>

            <a class="btn btn-primary" href="<?= site_url('login') ?>"><?= lang('Auth.login') ?></a>
        </div>
    </div>
</main>
<?= $this->endSection() ?>
