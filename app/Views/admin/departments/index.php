<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Departments &amp; Roles</h1>
        <div class="subtitle">
            <?php if ($isSuper): ?>
                Who runs each department, where its tickets go, and what the assistant knows.
            <?php else: ?>
                The departments you run.
            <?php endif ?>
        </div>
    </div>
    <?php if ($canCreate): ?>
        <form action="/admin/departments" method="post" class="dept-add">
            <?= csrf_field() ?>
            <input type="text" name="name" maxlength="80" placeholder="New department name" aria-label="New department name" required>
            <button type="submit" class="btn"><?= icon('plus', 16) ?> Add</button>
        </form>
    <?php endif ?>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<?php if ($canCreate): ?>
    <a class="dept-global" href="/admin/departments/0/knowledge">
        <span class="dept-global-ico"><?= icon('book', 18) ?></span>
        <span class="dept-global-text">
            <b>Company-wide knowledge</b>
            <span><?= (int) $globalArticles ?> article<?= (int) $globalArticles === 1 ? '' : 's' ?>, <?= (int) $globalGuardrails ?> guardrail<?= (int) $globalGuardrails === 1 ? '' : 's' ?>, used by every department</span>
        </span>
        <span class="dept-global-go"><?= icon('chevron-down', 16) ?></span>
    </a>
<?php endif ?>

<?php if (empty($departments)): ?>
    <div class="empty-state">
        <?= spot('org') ?>
        <div><?= $isSuper ? 'No departments yet. Add one above.' : 'No departments are assigned to you yet. Ask a super admin.' ?></div>
    </div>
<?php endif ?>

<form action="/admin/departments/bulk" method="post" id="dept-form">
    <?= csrf_field() ?>

    <div class="dept-list">
    <?php foreach ($departments as $d): ?>
        <?php
            $id       = (int) $d['id'];
            $articles = (int) $d['article_count'];
            $rails    = (int) $d['guardrail_count'];
            $active   = (int) $d['is_active'] === 1;
            $mode     = (string) ($d['assignment_mode'] ?? 'none');
            $roleN    = count($d['roles']);
        ?>
        <details class="dept <?= $active ? '' : 'is-off' ?>" data-dept="<?= $id ?>">
            <summary class="dept-sum">
                <span class="dept-chev"><?= icon('chevron-down', 18) ?></span>
                <span class="dept-sum-name"><?= esc($d['name']) ?></span>
                <?php if (! $active): ?><span class="dept-flag">Hidden</span><?php endif ?>
                <span class="dept-dirty" title="Unsaved changes"></span>
                <span class="dept-meta">
                    <span title="Staff"><?= icon('users', 15) ?> <?= (int) $d['staff_count'] ?></span>
                    <span title="Roles"><?= icon('tag', 15) ?> <?= $roleN ?></span>
                    <span class="dept-ai <?= $articles > 0 ? 'is-on' : 'is-off' ?>" title="<?= $articles > 0 ? 'The assistant has knowledge for this team' : 'The assistant has no knowledge for this team yet' ?>"><?= icon('sparkle', 15) ?> <?= $articles > 0 ? 'Briefed' : 'No context' ?></span>
                </span>
            </summary>

            <div class="dept-body">
                <div class="dept-sec">
                    <h3><?= icon('department', 16) ?> Basics</h3>
                    <div class="dept-fields is-basics">
                        <div class="field">
                            <label for="n-<?= $id ?>">Name</label>
                            <input type="text" id="n-<?= $id ?>" name="dept[<?= $id ?>][name]" value="<?= esc($d['name']) ?>" maxlength="80" required>
                        </div>
                        <div class="field field-wide">
                            <label for="h-<?= $id ?>">Handles</label>
                            <input type="text" id="h-<?= $id ?>" name="dept[<?= $id ?>][handles]" value="<?= esc($d['handles'] ?? '') ?>" maxlength="150" placeholder="e.g. IT support, accounts, email, printers">
                        </div>
                        <div class="field">
                            <label for="act-<?= $id ?>">Status</label>
                            <select id="act-<?= $id ?>" name="dept[<?= $id ?>][is_active]">
                                <option value="1" <?= $active ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= $active ? '' : 'selected' ?>>Hidden from new tickets</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="dept-sec">
                    <h3><?= icon('users', 16) ?> People</h3>
                    <div class="dept-fields">
                        <?php if ($isSuper): ?>
                            <div class="field">
                                <label for="sv-<?= $id ?>">Operational manager</label>
                                <select id="sv-<?= $id ?>" name="dept[<?= $id ?>][supervisor_id]">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($supervisors as $sv): ?>
                                        <option value="<?= (int) $sv['id'] ?>" <?= (int) ($d['supervisor_id'] ?? 0) === (int) $sv['id'] ? 'selected' : '' ?>><?= esc($sv['name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                        <?php endif ?>
                        <div class="field">
                            <label for="tl-<?= $id ?>">Team leader</label>
                            <select id="tl-<?= $id ?>" name="dept[<?= $id ?>][team_leader_id]">
                                <option value="">Unassigned</option>
                                <?php foreach ($d['leads'] as $ld): ?>
                                    <option value="<?= (int) $ld['id'] ?>" <?= (int) ($d['team_leader_id'] ?? 0) === (int) $ld['id'] ? 'selected' : '' ?>><?= esc($ld['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="dept-sec">
                    <h3><?= icon('route', 16) ?> Ticket routing</h3>
                    <div class="dept-fields">
                        <div class="field">
                            <label for="am-<?= $id ?>">New tickets go to</label>
                            <select id="am-<?= $id ?>" name="dept[<?= $id ?>][assignment_mode]" data-assign-mode>
                                <option value="none" <?= $mode === 'none' ? 'selected' : '' ?>>Nobody, the team picks them up</option>
                                <option value="round_robin" <?= $mode === 'round_robin' ? 'selected' : '' ?>>Next agent, fewest open tickets first</option>
                                <option value="default_person" <?= $mode === 'default_person' ? 'selected' : '' ?>>One default person</option>
                            </select>
                        </div>
                        <div class="field" data-default-person>
                            <label for="da-<?= $id ?>">Default person</label>
                            <select id="da-<?= $id ?>" name="dept[<?= $id ?>][default_assignee_id]">
                                <option value="">None</option>
                                <?php foreach ($d['assignees'] as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" <?= (int) ($d['default_assignee_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="ai-<?= $id ?>"><?= icon('cpu', 14) ?> AI reads tickets with</label>
                            <select id="ai-<?= $id ?>" name="dept[<?= $id ?>][allow_cloud_ai]">
                                <option value="1" <?= (int) ($d['allow_cloud_ai'] ?? 1) === 1 ? 'selected' : '' ?>>Local model, cloud if needed</option>
                                <option value="0" <?= (int) ($d['allow_cloud_ai'] ?? 1) === 0 ? 'selected' : '' ?>>Local model only (private)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="dept-sec">
                    <h3><?= icon('tag', 16) ?> Roles</h3>
                    <div class="roles">
                        <div class="roles-head" aria-hidden="true"><span>Role</span><span>What it handles</span><span></span></div>
                        <?php foreach ($d['roles'] as $r): ?>
                            <div class="roles-row">
                                <input type="text" class="role-name" name="role[<?= (int) $r['id'] ?>][name]" value="<?= esc($r['name']) ?>" maxlength="80" aria-label="Role name">
                                <input type="text" class="role-handles" name="role[<?= (int) $r['id'] ?>][handles]" value="<?= esc($r['handles'] ?? '') ?>" maxlength="150" placeholder="e.g. leave, sick leave, attendance" aria-label="What <?= esc($r['name'], 'attr') ?> handles">
                                <button type="button" class="icon-btn is-danger" data-delete-role="<?= (int) $r['id'] ?>" title="Delete role" aria-label="Delete the <?= esc($r['name'], 'attr') ?> role"><?= icon('trash', 15) ?></button>
                            </div>
                        <?php endforeach ?>
                        <div class="roles-row roles-new">
                            <input type="text" class="role-name" name="newrole[<?= $id ?>][name]" maxlength="80" placeholder="New role" aria-label="New role name">
                            <input type="text" class="role-handles" name="newrole[<?= $id ?>][handles]" maxlength="150" placeholder="What it handles" aria-label="What the new role handles">
                            <span class="roles-new-ico" aria-hidden="true"><?= icon('plus', 15) ?></span>
                        </div>
                    </div>
                </div>

                <div class="dept-kb <?= $articles > 0 ? '' : 'is-empty' ?>">
                    <span class="dept-kb-ico"><?= icon('book', 18) ?></span>
                    <span class="dept-kb-text">
                        <b><?= $articles ?> article<?= $articles === 1 ? '' : 's' ?>, <?= $rails ?> guardrail<?= $rails === 1 ? '' : 's' ?></b>
                        <?php if ($articles === 0): ?><span>No articles yet, so every ticket here goes straight to a person.</span><?php endif ?>
                    </span>
                    <a class="btn btn-secondary btn-sm" href="/admin/departments/<?= $id ?>/knowledge"><?= icon('sparkle', 14) ?> Manage knowledge</a>
                </div>
            </div>
        </details>
    <?php endforeach ?>
    </div>

    <?php if (! empty($departments)): ?>
        <div class="save-bar">
            <span class="save-note" id="save-note" aria-live="polite"></span>
            <button type="submit" class="btn"><?= icon('check', 16) ?> Save all changes</button>
        </div>
    <?php endif ?>
</form>

<?php foreach ($departments as $d): ?>
    <?php foreach ($d['roles'] as $r): ?>
        <form action="/admin/departments/roles/<?= (int) $r['id'] ?>/delete" method="post" id="delrole-<?= (int) $r['id'] ?>" class="hidden-form">
            <?= csrf_field() ?>
        </form>
    <?php endforeach ?>
<?php endforeach ?>

<script>
(function () {
    document.querySelectorAll('[data-delete-role]').forEach(function (b) {
        b.addEventListener('click', function () {
            var id = b.getAttribute('data-delete-role');
            var name = b.parentNode.querySelector('input').value;
            if (confirm('Delete the "' + name + '" role?')) {
                document.getElementById('delrole-' + id).submit();
            }
        });
    });

    var depts = Array.prototype.slice.call(document.querySelectorAll('details[data-dept]'));
    var key = 'dept-open';
    var open = [];
    try { open = JSON.parse(sessionStorage.getItem(key) || '[]'); } catch (e) {}
    depts.forEach(function (d) {
        if (depts.length === 1 || open.indexOf(d.getAttribute('data-dept')) !== -1) d.open = true;
        d.addEventListener('toggle', function () {
            var ids = depts.filter(function (x) { return x.open; }).map(function (x) { return x.getAttribute('data-dept'); });
            try { sessionStorage.setItem(key, JSON.stringify(ids)); } catch (e) {}
        });

        var mode = d.querySelector('[data-assign-mode]');
        var person = d.querySelector('[data-default-person]');
        if (mode && person) {
            var sync = function () { person.hidden = mode.value !== 'default_person'; };
            mode.addEventListener('change', sync);
            sync();
        }
    });

    var form = document.getElementById('dept-form');
    var note = document.getElementById('save-note');
    if (!form || !note) return;
    var dirty = false;
    form.addEventListener('input', function (e) {
        var d = e.target.closest('details[data-dept]');
        if (d) d.classList.add('is-dirty');
        if (dirty) return;
        dirty = true;
        note.textContent = 'Unsaved changes';
        note.classList.add('is-dirty');
    });
    form.addEventListener('invalid', function (e) {
        var d = e.target.closest('details[data-dept]');
        if (d) d.open = true;
    }, true);
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>

<?= $this->endSection() ?>
