<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1><?= $forced ? 'Choose a new password' : 'Change password' ?></h1>
        <div class="subtitle"><?= $forced ? 'Your password was set by an admin. Pick your own to continue.' : 'Update the password you use to sign in.' ?></div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<div class="form-card password-card">
    <?= $this->include('account/_password_form') ?>
    <?php if ($forced): ?>
        <form action="/logout" method="post" id="pw-logout" hidden>
            <?= csrf_field() ?>
        </form>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
