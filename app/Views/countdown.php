<p class="text-center mt-4 mb-0">
    <?= lang('Auth.timeLeft') ?>:
    <strong class="fs-4 ms-1" data-countdown="<?= $seconds ?>" data-redirect="<?= site_url('login') ?>"><?= gmdate('i:s', $seconds) ?></strong>
</p>
