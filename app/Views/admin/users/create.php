<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<a href="/admin/users" class="back-link"><?= icon('chevron-left', 14) ?> Back to accounts</a>

<div class="page-header">
    <div>
        <h1>New Account</h1>
        <div class="subtitle">Create a staff or requester login.</div>
    </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<div class="form-card narrow">
    <form action="/admin/users" method="post">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= esc(old('name')) ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Temporary password</label>
            <input type="password" id="password" name="password" required minlength="12" autocomplete="new-password">
            <div class="field-hint">At least 12 characters. Share it securely. They must change it at their first sign in.</div>
        </div>

        <div class="form-group">
            <label for="company">Company</label>
            <select id="company" name="company">
                <option value="">Not set</option>
                <?php foreach (companies() as $co): ?>
                    <option value="<?= esc($co) ?>" <?= (old('company')) === $co ? 'selected' : '' ?>><?= esc($co) ?></option>
                <?php endforeach ?>
            </select>
        </div>


        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="requester" <?= old('role') === 'requester' ? 'selected' : '' ?>><?= role_label('requester') ?></option>
                <option value="agent" <?= old('role') === 'agent' ? 'selected' : '' ?>><?= role_label('agent') ?></option>
                <option value="team_leader" <?= old('role') === 'team_leader' ? 'selected' : '' ?>><?= role_label('team_leader') ?></option>
                <option value="supervisor" <?= old('role') === 'supervisor' ? 'selected' : '' ?>><?= role_label('supervisor') ?></option>
                <option value="superadmin" <?= old('role') === 'superadmin' ? 'selected' : '' ?>><?= role_label('superadmin') ?></option>
            </select>
        </div>

        <?= view('admin/users/_departments', ['kind' => (string) old('role'), 'single' => (string) old('department'), 'picked' => (array) old('departments')]) ?>


        <div class="form-group checkbox-row" id="knowledge-row" <?= old('role') === 'agent' ? '' : 'hidden' ?>>
            <input type="checkbox" id="can_edit_knowledge" name="can_edit_knowledge" value="1" <?= old('can_edit_knowledge') ? 'checked' : '' ?>>
            <label for="can_edit_knowledge">Can edit their department's AI knowledge</label>
        </div>

        <button type="submit" class="btn"><?= icon('check', 16) ?> Create account</button>
    </form>
</div>
<script>
(function () {
    var kind = document.getElementById('role');
    if (!kind) return;
    function sync() {
        var v = kind.value;
        var show = function (id, on) { var el = document.getElementById(id); if (el) el.hidden = !on; };
        show('dept-group', v === 'agent' || v === 'team_leader');
        show('depts-group', v === 'supervisor');
        show('role-group', v === 'agent' || v === 'team_leader');
        show('knowledge-row', v === 'agent');
    }
    kind.addEventListener('change', sync);
    sync();
})();
</script>

<?= $this->endSection() ?>
