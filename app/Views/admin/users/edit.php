<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<a href="/admin/users" class="back-link"><?= icon('chevron-left', 14) ?> Back to accounts</a>

<div class="page-header">
    <div>
        <h1><?= esc($editUser['name']) ?></h1>
        <div class="subtitle"><?= esc($editUser['email']) ?></div>
    </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>

<div class="form-card narrow">
    <form action="/admin/users/<?= $editUser['id'] ?>" method="post">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= esc($editUser['name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" value="<?= esc($editUser['email']) ?>" disabled>
            <div class="field-hint">Email can't be changed here.</div>
        </div>

        <div class="form-group">
            <label for="password">Reset password</label>
            <input type="password" id="password" name="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current password">
            <div class="field-hint">At least 12 characters. They must change it at their next sign in.</div>
        </div>

        <div class="form-group">
            <label for="company">Company</label>
            <select id="company" name="company">
                <option value="">Not set</option>
                <?php foreach (companies() as $co): ?>
                    <option value="<?= esc($co) ?>" <?= ($editUser['company'] ?? '') === $co ? 'selected' : '' ?>><?= esc($co) ?></option>
                <?php endforeach ?>
            </select>
        </div>


        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role" onchange="document.getElementById('dept-group').style.display = ['agent','team_leader','supervisor'].indexOf(this.value) !== -1 ? 'block' : 'none'">
                <option value="requester" <?= ($editUser['role'] ?? '') === 'requester' ? 'selected' : '' ?>><?= role_label('requester') ?></option>
                <option value="agent" <?= ($editUser['role'] ?? '') === 'agent' ? 'selected' : '' ?>><?= role_label('agent') ?></option>
                <option value="team_leader" <?= ($editUser['role'] ?? '') === 'team_leader' ? 'selected' : '' ?>><?= role_label('team_leader') ?></option>
                <option value="supervisor" <?= ($editUser['role'] ?? '') === 'supervisor' ? 'selected' : '' ?>><?= role_label('supervisor') ?></option>
                <option value="superadmin" <?= ($editUser['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>><?= role_label('superadmin') ?></option>
            </select>
        </div>

        <div class="form-group" id="dept-group" style="display:<?= in_array($editUser['role'], ['agent','team_leader','supervisor'], true) ? 'block' : 'none' ?>">
            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">Select a department...</option>
                <?php foreach (departments() as $dept): ?>
                    <option value="<?= esc($dept) ?>" <?= $editUser['department'] === $dept ? 'selected' : '' ?>><?= esc($dept) ?></option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="form-group" id="role-group" style="display:<?= in_array($editUser['role'], ['agent','team_leader'], true) ? 'block' : 'none' ?>">
            <label for="department_role_id">Role in department</label>
            <select id="department_role_id" name="department_role_id" data-selected="<?= (int) ($editUser['department_role_id'] ?? 0) ?>">
                <option value="">No specific role</option>
            </select>
            <div class="field-hint">Optional. The job title within that department.</div>
        </div>


        <div class="form-group checkbox-row">
            <input type="checkbox" id="can_edit_knowledge" name="can_edit_knowledge" value="1" <?= (int) ($editUser['can_edit_knowledge'] ?? 0) === 1 ? 'checked' : '' ?>>
            <label for="can_edit_knowledge">May edit their department's AI knowledge</label>
        </div>
        <div class="field-hint">Only adds anything for an agent. Operational managers and team leaders already edit the guides for the departments they run.</div>

        <div class="form-group checkbox-row">
            <input type="checkbox" id="is_active" name="is_active" value="1" <?= (int) $editUser['is_active'] === 1 ? 'checked' : '' ?>>
            <label for="is_active">Account active</label>
        </div>

        <?php $endsOn = ! empty($editUser['expires_at']) ? date('Y-m-d', strtotime($editUser['expires_at'])) : ''; ?>
        <div class="form-group">
            <label for="expires_on">Access ends</label>
            <input type="date" id="expires_on" name="expires_on" value="<?= esc(old('expires_on', $endsOn), 'attr') ?>">
            <div class="field-hint"><?= \App\Models\UserModel::isExpired($editUser) ? 'This account passed its end date, so it cannot sign in. Clear the date or pick a later one.' : 'Leave empty to keep the account open.' ?></div>
        </div>

        <button type="submit" class="btn"><?= icon('check', 16) ?> Save changes</button>
    </form>

<script>
window.UHD_DEPT_ROLES = <?= json_encode($deptRoles ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
(function () {
    var dept = document.getElementById('department');
    var role = document.getElementById('department_role_id');
    var kind = document.getElementById('role');
    var group = document.getElementById('role-group');
    if (!dept || !role) return;

    function fill() {
        var want = role.getAttribute('data-selected') || '';
        var list = (window.UHD_DEPT_ROLES || {})[dept.value] || [];
        role.innerHTML = '<option value="">No specific role</option>';
        list.forEach(function (r) {
            var o = document.createElement('option');
            o.value = r.id; o.textContent = r.name;
            if (String(r.id) === String(want)) o.selected = true;
            role.appendChild(o);
        });
        if (group) group.style.display = ['agent','team_leader'].indexOf(kind.value) !== -1 ? 'block' : 'none';
    }

    dept.addEventListener('change', function () { role.setAttribute('data-selected', ''); fill(); });
    kind.addEventListener('change', fill);
    fill();
})();
</script>
</div>

<div class="form-card narrow mfa-card">
    <h2 class="section-title"><?= icon('shield', 16) ?> Two-step sign-in</h2>
    <p>
        <?= ! empty($mfaEnabled) ? 'On.' : 'Not set up.' ?>
        <?= ! empty($mfaRequired) ? 'Required for this role.' : 'Optional for this role.' ?>
        <?= (string) ($editUser['sso_subject'] ?? '') !== '' ? 'Linked to a Microsoft account.' : '' ?>
    </p>
    <form action="/admin/users/<?= (int) $editUser['id'] ?>/mfa-reset" method="post" onsubmit="return confirm('Reset two-step sign-in for this person? Their authenticator app and recovery codes stop working.');">
        <?= csrf_field() ?>
        <div class="field-hint">Use this when someone loses their phone. It also unlinks their Microsoft account so the next Microsoft sign in links again.</div>
        <button type="submit" class="btn btn-secondary"><?= icon('lock', 16) ?> Reset two-step sign-in</button>
    </form>
</div>

<?= $this->endSection() ?>
