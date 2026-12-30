<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<?php
    $tab     = 'manage';
    $isSuper = true;
?>

<div class="page-header">
    <div>
        <h1>Manage rooms</h1>
        <div class="subtitle">Add rooms people can book, keep their details current, and hide rooms that are out of use.</div>
    </div>
    <div class="page-actions">
        <?php include __DIR__ . '/_nav.php' ?>
    </div>
</div>

<?php include __DIR__ . '/_flash.php' ?>

<details class="room-item room-add" <?= old('name') !== null || $rooms === [] ? 'open' : '' ?>>
    <summary><span class="room-add-plus"><?= icon('plus', 18) ?></span><span><strong>Add a room</strong><small>Name, size, company and layout</small></span></summary>
    <form action="/rooms/manage" method="post" class="room-add-form">
        <?= csrf_field() ?>
        <div class="room-edit-grid">
            <div>
                <label for="new-name">Name</label>
                <input type="text" id="new-name" name="name" maxlength="80" required value="<?= esc(old('name', '')) ?>" placeholder="e.g. Huddle Room">
            </div>
            <div>
                <label for="new-location">Location</label>
                <input type="text" id="new-location" name="location" maxlength="150" value="<?= esc(old('location', '')) ?>" placeholder="e.g. 3rd floor, east wing">
            </div>
            <div>
                <label for="new-capacity">Fits</label>
                <input type="text" id="new-capacity" name="capacity" inputmode="numeric" pattern="[0-9]*" maxlength="3" required value="<?= esc(old('capacity', '6')) ?>">
            </div>
            <div>
                <label for="new-equipment">Equipment</label>
                <input type="text" id="new-equipment" name="equipment" maxlength="255" value="<?= esc(old('equipment', '')) ?>" placeholder="TV, conference phone, whiteboard">
            </div>
            <div>
                <label for="co-new">Company</label>
                <select id="co-new" name="company">
                    <option value="">Shared by everyone</option>
                    <?php foreach (companies() as $co): ?>
                        <option value="<?= esc($co, 'attr') ?>" <?= (string) old('company', '') === $co ? 'selected' : '' ?>><?= esc($co) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <fieldset class="layout-pick">
                <legend>Layout icon</legend>
                <?php $picked = (string) old('layout', ''); ?>
                <div class="layout-opts">
                    <label class="layout-opt" title="Guess from name and size">
                        <input type="radio" name="layout" value="" <?= $picked === '' ? 'checked' : '' ?>>
                        <span class="layout-tile"><?= icon('sparkle', 20) ?></span>
                        <span class="sr-only">Guess from name and size</span>
                    </label>
                    <?php foreach (\App\Models\RoomModel::LAYOUTS as $key => $label): ?>
                        <label class="layout-opt" title="<?= esc($label, 'attr') ?>">
                            <input type="radio" name="layout" value="<?= esc($key, 'attr') ?>" <?= $picked === $key ? 'checked' : '' ?>>
                            <span class="layout-tile"><?= room_art(['layout' => $key], 30) ?></span>
                            <span class="sr-only"><?= esc($label) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        </div>
        <div class="room-edit-foot">
            <div class="checkbox-row">
                <input type="checkbox" id="new-approval" name="needs_approval" value="1" <?= old('needs_approval') ? 'checked' : '' ?>>
                <label for="new-approval">Bookings need an operational manager to approve them</label>
            </div>
            <button type="submit" class="btn btn-sm"><?= icon('plus', 15) ?> Add room</button>
        </div>
    </form>
</details>

<?php if ($rooms === []): ?>
    <div class="empty-state">
        <?= spot('rooms') ?>
        <div>No rooms yet. Add the first one above.</div>
    </div>
<?php endif ?>

<div class="room-list">
    <?php foreach ($rooms as $r): ?>
        <?php $id = (int) $r['id']; $on = (int) $r['is_active'] === 1; ?>
        <section class="room-item room-edit <?= $on ? '' : 'is-off' ?>">
            <?= room_art($r, 44) ?>
            <form action="/rooms/manage/<?= $id ?>" method="post" class="room-edit-form">
                <?= csrf_field() ?>
                <div class="room-edit-grid">
                    <div>
                        <label for="n-<?= $id ?>">Name</label>
                        <input type="text" id="n-<?= $id ?>" name="name" maxlength="80" required value="<?= esc($r['name']) ?>">
                    </div>
                    <div>
                        <label for="l-<?= $id ?>">Location</label>
                        <input type="text" id="l-<?= $id ?>" name="location" maxlength="150" value="<?= esc($r['location'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="c-<?= $id ?>">Fits</label>
                        <input type="text" id="c-<?= $id ?>" name="capacity" inputmode="numeric" pattern="[0-9]*" maxlength="3" required value="<?= (int) $r['capacity'] ?>">
                    </div>
                    <div>
                        <label for="e-<?= $id ?>">Equipment</label>
                        <input type="text" id="e-<?= $id ?>" name="equipment" maxlength="255" value="<?= esc($r['equipment'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="co-<?= $id ?>">Company</label>
                        <select id="co-<?= $id ?>" name="company">
                            <option value="">Shared by everyone</option>
                            <?php foreach (companies() as $co): ?>
                                <option value="<?= esc($co, 'attr') ?>" <?= (string) ($r['company'] ?? '') === $co ? 'selected' : '' ?>><?= esc($co) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <fieldset class="layout-pick">
                        <legend>Layout icon</legend>
                        <?php $picked = (string) ($r['layout'] ?? ''); ?>
                        <div class="layout-opts">
                            <label class="layout-opt" title="Guess from name and size">
                                <input type="radio" name="layout" value="" <?= $picked === '' ? 'checked' : '' ?>>
                                <span class="layout-tile"><?= icon('sparkle', 20) ?></span>
                                <span class="sr-only">Guess from name and size</span>
                            </label>
                            <?php foreach (\App\Models\RoomModel::LAYOUTS as $key => $label): ?>
                                <label class="layout-opt" title="<?= esc($label, 'attr') ?>">
                                    <input type="radio" name="layout" value="<?= esc($key, 'attr') ?>" <?= $picked === $key ? 'checked' : '' ?>>
                                    <span class="layout-tile"><?= room_art(['layout' => $key], 30) ?></span>
                                    <span class="sr-only"><?= esc($label) ?></span>
                                </label>
                            <?php endforeach ?>
                        </div>
                    </fieldset>
                </div>
                <div class="room-edit-foot">
                    <div class="checkbox-row">
                        <input type="checkbox" id="a-<?= $id ?>" name="needs_approval" value="1" <?= (int) $r['needs_approval'] === 1 ? 'checked' : '' ?>>
                        <label for="a-<?= $id ?>">Needs approval</label>
                    </div>
                    <span class="pill <?= $on ? 'pill-status-resolved' : 'pill-status-closed' ?>"><?= $on ? 'Bookable' : 'Hidden' ?></span>
                    <button type="submit" class="btn btn-sm"><?= icon('check', 14) ?> Save</button>
                </div>
            </form>
            <div class="row-actions">
                <form action="/rooms/manage/<?= $id ?>/toggle" method="post"
                      <?= $on ? 'onsubmit="return confirm(\'Hide ' . esc($r['name'], 'js') . ' from booking? Existing bookings stay.\');"' : '' ?>>
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-chip <?= $on ? 'is-danger' : '' ?>"><?= $on ? icon('power', 15) . ' Deactivate' : icon('refresh', 15) . ' Make bookable again' ?></button>
                </form>
                <a class="btn-chip" href="/rooms/week?room=<?= $id ?>"><?= icon('calendar', 15) ?> See this week</a>
            </div>
        </section>
    <?php endforeach ?>
</div>

<?= $this->endSection() ?>
