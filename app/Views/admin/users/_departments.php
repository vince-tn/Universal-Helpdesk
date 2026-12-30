<?php
$kind   = (string) ($kind ?? '');
$single = (string) ($single ?? '');
$picked = array_map('strval', (array) ($picked ?? []));
$scoped = in_array($kind, ['agent', 'team_leader', 'supervisor'], true);
?>
<div class="form-group" id="dept-group" <?= $scoped && $kind !== 'supervisor' ? '' : 'hidden' ?>>
    <label for="department">Department</label>
    <select id="department" name="department">
        <option value="">Select a department...</option>
        <?php foreach (departments() as $dept): ?>
            <option value="<?= esc($dept) ?>" <?= $single === $dept ? 'selected' : '' ?>><?= esc($dept) ?></option>
        <?php endforeach ?>
    </select>
</div>

<fieldset class="form-group pick-group" id="depts-group" <?= $kind === 'supervisor' ? '' : 'hidden' ?>>
    <legend>Departments</legend>
    <div class="pick-chips">
        <?php foreach (departments() as $dept): ?>
            <label class="pick-chip">
                <input type="checkbox" name="departments[]" value="<?= esc($dept) ?>" <?= in_array($dept, $picked, true) ? 'checked' : '' ?>>
                <span><?= icon('check', 14) ?><?= esc($dept) ?></span>
            </label>
        <?php endforeach ?>
    </div>
</fieldset>
