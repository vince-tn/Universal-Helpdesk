<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Notifications</h1>
        <div class="subtitle">Mentions, assignments, replies and approvals for you.</div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<?php if (empty($notifications)): ?>
    <div class="empty-state">
        <?= spot('inbox') ?>
        <div>Nothing yet. When somebody types <strong>@<?= esc(explode(' ', current_user()['name'])[0]) ?></strong> on a ticket or gives you one, it lands here.</div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="notif-list">
            <?php foreach ($notifications as $n): ?>
                <a class="notif <?= (int) $n['is_read'] === 0 ? 'is-unread' : '' ?>" href="/notifications/<?= (int) $n['id'] ?>">
                    <span class="notif-dot"></span>
                    <span class="notif-body">
                        <?php if (($n['type'] ?? 'mention') === 'mention'): ?>
                            <span class="notif-actor"><?= esc($n['actor_name'] ?? 'Someone') ?></span>
                        <?php endif ?>
                        <span class="notif-text"><?= esc($n['body']) ?></span>
                        <span class="notif-time"><?= esc(date('j M, g:i A', strtotime((string) $n['created_at'])) . ' ' . brand()->timezoneLabel) ?></span>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>

<?= $this->endSection() ?>
