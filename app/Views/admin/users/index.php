<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<?php
    function rolePillClass(string $role): string {
        return match ($role) {
            'superadmin' => 'pill-role-superadmin',
            'agent' => 'pill-role-agent',
            default => 'pill-role-requester',
        };
    }

    $distinct = static function (array $users, string $key): array {
        $values = array_values(array_unique(array_filter(array_map(static fn ($u) => trim((string) ($u[$key] ?? '')), $users), static fn ($v) => $v !== '')));
        natcasesort($values);
        return array_values($values);
    };
    $deptOptions    = $distinct($users, 'department');
    $companyOptions = $distinct($users, 'company');
    $roleOptions    = array_values(array_unique(array_map(static fn ($u) => (string) $u['role'], $users)));
?>

<div class="page-header">
    <div>
        <h1>Manage Staff &amp; Accounts</h1>
        <div class="subtitle">Create agents scoped to a department, or promote another superadmin.</div>
    </div>
    <a href="/admin/users/new" class="btn"><?= icon('plus', 16) ?> New Account</a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<div class="toolbar staff-filters" data-staff-filters>
    <div class="search-field">
        <?= icon('search', 16) ?>
        <input type="search" data-f="q" placeholder="Search name or email" aria-label="Search staff">
    </div>
    <select data-f="dept" aria-label="Department">
        <option value="">All departments</option>
        <?php foreach ($deptOptions as $opt): ?>
            <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
        <?php endforeach ?>
        <option value="-">No department</option>
    </select>
    <select data-f="role" aria-label="Role">
        <option value="">All roles</option>
        <?php foreach ($roleOptions as $opt): ?>
            <option value="<?= esc($opt) ?>"><?= esc(role_label($opt)) ?></option>
        <?php endforeach ?>
    </select>
    <?php if (! empty($companyOptions)): ?>
    <select data-f="company" aria-label="Company">
        <option value="">All companies</option>
        <?php foreach ($companyOptions as $opt): ?>
            <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
        <?php endforeach ?>
        <option value="-">No company</option>
    </select>
    <?php endif ?>
    <select data-f="status" aria-label="Status">
        <option value="">Any status</option>
        <option value="active">Active</option>
        <option value="disabled">Disabled</option>
    </select>
</div>

<div class="result-count" data-staff-count><?= count($users) ?> <?= count($users) === 1 ? 'person' : 'people' ?></div>

<div class="card">
    <table class="staff-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Company</th>
                <th>Role</th>
                <th>Department</th>
                <th>Status</th>
                <th class="col-actions"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <?php $expired = \App\Models\UserModel::isExpired($u); $active = (int) $u['is_active'] === 1 && ! $expired; ?>
                <tr data-staff
                    data-q="<?= esc(strtolower($u['name'] . ' ' . $u['email']), 'attr') ?>"
                    data-dept="<?= esc(trim((string) ($u['department'] ?? '')) ?: '-', 'attr') ?>"
                    data-role="<?= esc($u['role'], 'attr') ?>"
                    data-company="<?= esc(trim((string) ($u['company'] ?? '')) ?: '-', 'attr') ?>"
                    data-status="<?= $active ? 'active' : 'disabled' ?>">
                    <td class="staff-who"><strong><?= esc($u['name']) ?></strong><span><?= esc($u['email']) ?></span></td>
                    <td class="cell-muted staff-co<?= trim((string) ($u['company'] ?? '')) === '' ? ' is-none' : '' ?>"><?= company_logo($u['company'] ?? null, null, 18) ?><?= esc($u['company'] ?? '—') ?></td>
                    <td class="staff-role">
                        <span class="pill <?= rolePillClass($u['role']) ?>"><?= esc(role_label($u['role'])) ?></span>
                        <?php if (in_array((int) $u['id'], $leaderIds, true)): ?>
                            <span class="badge-lead"><?= icon('shield', 10) ?> Leads <?= esc($leadsOf[(int) $u['id']] ?? '') ?></span>
                        <?php endif ?>
                    </td>
                    <td class="cell-muted staff-dept<?= trim((string) ($u['department'] ?? '')) === '' ? ' is-none' : '' ?>"><?= esc($u['department'] ?? '—') ?></td>
                    <td class="staff-status"><?= $active ? '<span class="pill pill-status-resolved">Active</span>' : ($expired ? '<span class="pill pill-status-closed">Expired</span>' : '<span class="pill pill-status-closed">Disabled</span>') ?><?= ! empty($u['expires_at']) ? '<div class="cell-sub">' . ($expired ? 'Ended ' : 'Ends ') . esc(date('j M Y', strtotime($u['expires_at']))) . '</div>' : '' ?></td>
                    <td class="col-actions">
                        <div class="icon-actions">
                            <a href="/admin/users/<?= $u['id'] ?>/edit" class="icon-btn" title="Edit <?= esc($u['name'], 'attr') ?>" aria-label="Edit <?= esc($u['name'], 'attr') ?>"><?= icon('edit', 16) ?></a>
                            <form action="/admin/users/<?= $u['id'] ?>/toggle" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="icon-btn <?= $active ? '' : 'is-off' ?>" title="<?= $active ? 'Disable' : 'Enable' ?> account" aria-label="<?= $active ? 'Disable' : 'Enable' ?> <?= esc($u['name'], 'attr') ?>"><?= icon('power', 16) ?></button>
                            </form>
                            <form action="/admin/users/<?= $u['id'] ?>/delete" method="post"
                                  onsubmit="return confirm('Permanently delete <?= esc($u['name'], 'js') ?>? Their tickets stay, but they will be unassigned.');">
                                <?= csrf_field() ?>
                                <button type="submit" class="icon-btn is-danger" title="Delete account" aria-label="Delete <?= esc($u['name'], 'attr') ?>"><?= icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            <tr class="staff-none" data-staff-none hidden><td colspan="6">Nobody matches these filters.</td></tr>
        </tbody>
    </table>
</div>

<script>
(function () {
    var bar = document.querySelector('[data-staff-filters]');
    if (!bar) return;
    var rows = Array.prototype.slice.call(document.querySelectorAll('tr[data-staff]'));
    var none = document.querySelector('[data-staff-none]');
    var count = document.querySelector('[data-staff-count]');
    var inputs = Array.prototype.slice.call(bar.querySelectorAll('[data-f]'));
    var key = 'staff-filters';

    function apply() {
        var f = {};
        inputs.forEach(function (el) { f[el.getAttribute('data-f')] = el.value.trim(); });
        var q = (f.q || '').toLowerCase(), shown = 0;
        rows.forEach(function (r) {
            var ok = (!q || r.getAttribute('data-q').indexOf(q) !== -1)
                && (!f.dept || r.getAttribute('data-dept') === f.dept)
                && (!f.role || r.getAttribute('data-role') === f.role)
                && (!f.company || r.getAttribute('data-company') === f.company)
                && (!f.status || r.getAttribute('data-status') === f.status);
            r.hidden = !ok;
            if (ok) shown++;
        });
        none.hidden = shown !== 0;
        count.textContent = shown + (shown === 1 ? ' person' : ' people');
        try { sessionStorage.setItem(key, JSON.stringify(f)); } catch (e) {}
    }

    try {
        var saved = JSON.parse(sessionStorage.getItem(key) || '{}');
        inputs.forEach(function (el) {
            var v = saved[el.getAttribute('data-f')];
            if (v && (el.tagName !== 'SELECT' || el.querySelector('option[value="' + v.replace(/"/g, '') + '"]'))) el.value = v;
        });
    } catch (e) {}

    inputs.forEach(function (el) { el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', apply); });
    apply();
})();
</script>

<?= $this->endSection() ?>
