<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<?php
    use App\Libraries\RoomTime;
    use App\Models\RoomModel;

    $tab     = 'day';
    $prev    = $day->modify('-1 day')->format('Y-m-d');
    $next    = $day->modify('+1 day')->format('Y-m-d');
    $isToday = $day->format('Y-m-d') === $now->format('Y-m-d');
    $coQ     = $company !== '' ? '&amp;company=' . rawurlencode($company) : '';

    $headers = [];
    foreach ($columns as $col) {
        $r     = $col['room'];
        $gear  = RoomModel::equipmentList($r['equipment'] ?? '');
        $html  = '<div class="rg-room">';
        $html .= room_art($r, 30) . '<span class="rg-room-text"><span class="rg-room-name">' . esc($r['name']) . '</span>';
        $html .= '<span class="rg-room-meta">' . (! empty($r['company']) ? company_logo($r['company'], null, 14) . esc($r['company']) . ' · ' : '') . 'Fits ' . (int) $r['capacity'] . ($gear !== [] ? ' · ' . esc(implode(', ', $gear)) : '') . '</span></span>';
        $html .= '<span class="rg-room-foot">';
        if ((int) $r['needs_approval'] === 1) {
            $html .= '<span class="rg-room-tag">Needs approval</span>';
        }
        $html .= '<a class="rg-room-issue" href="/tickets/new?room=' . (int) $r['id'] . '">' . icon('flag', 13) . ' Report an issue</a></span>';
        $html .= '</div>';
        $headers[] = $html;
    }
?>

<div class="page-header">
    <div>
        <h1>Room bookings</h1>
        <div class="subtitle">See which rooms are free and book one in seconds. Tap any open slot to start.</div>
    </div>
    <div class="page-actions">
        <?php include __DIR__ . '/_nav.php' ?>
        <a href="/rooms/book?date=<?= esc($day->format('Y-m-d')) ?>" class="btn"><?= icon('plus', 16) ?> Book a room</a>
    </div>
</div>

<?php include __DIR__ . '/_flash.php' ?>

<div class="room-toolbar">
    <div class="room-dates">
        <a class="btn btn-secondary btn-sm" href="/rooms?date=<?= esc($prev) ?><?= $coQ ?>" aria-label="Previous day"><?= icon('chevron-left', 14) ?></a>
        <strong class="room-day-label"><?= esc(RoomTime::weekday($day)) ?><?= $isToday ? ' · Today' : '' ?></strong>
        <a class="btn btn-secondary btn-sm room-next" href="/rooms?date=<?= esc($next) ?><?= $coQ ?>" aria-label="Next day"><?= icon('chevron-left', 14) ?></a>
        <?php if (! $isToday): ?>
            <a class="btn-chip" href="/rooms"><?= icon('calendar', 15) ?> Back to today</a>
        <?php endif ?>
    </div>
    <form method="get" action="/rooms" class="room-jump">
        <?php if (count($companies) > 0): ?>
            <label for="jump-company" class="sr-only">Company</label>
            <select id="jump-company" name="company" onchange="this.form.submit()">
                <option value="">All companies</option>
                <?php foreach ($companies as $co): ?>
                    <option value="<?= esc($co, 'attr') ?>" <?= $company === $co ? 'selected' : '' ?>><?= esc($co) ?></option>
                <?php endforeach ?>
            </select>
        <?php endif ?>
        <label for="jump-date" class="sr-only">Go to date</label>
        <input type="date" id="jump-date" name="date" value="<?= esc($day->format('Y-m-d')) ?>">
        <button type="submit" class="btn btn-secondary btn-sm">Go</button>
    </form>
</div>

<?php if ($rooms === []): ?>
    <div class="empty-state">
        <?= spot('rooms') ?>
        <div>No rooms have been set up yet.<?= $isSuper ? '' : ' Ask a super admin to add some.' ?></div>
        <?php if ($isSuper): ?>
            <div class="empty-actions"><a class="btn btn-sm" href="/rooms/manage"><?= icon('plus', 15) ?> Add the first room</a></div>
        <?php endif ?>
    </div>
<?php else: ?>
    <?php include __DIR__ . '/_grid.php' ?>
    <p class="room-foot">All times are Philippine time (PHT). Check in within 15 minutes of your start or the room is released for others.</p>
<?php endif ?>

<?= $this->endSection() ?>
