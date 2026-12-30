<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<?php
    $isGlobal = $department['id'] === null;
    $base     = '/admin/departments/' . (int) $pageId;

    $reach = static function (string $prefix, ?string $audience, ?string $company): string {
        $audience = $audience === 'staff' ? 'staff' : 'everyone';
        $out  = '<div class="field"><label for="' . $prefix . '-aud">Who gets it</label><select id="' . $prefix . '-aud" name="audience">';
        $out .= '<option value="everyone"' . ($audience === 'everyone' ? ' selected' : '') . '>Everyone</option>';
        $out .= '<option value="staff"' . ($audience === 'staff' ? ' selected' : '') . '>Staff only</option>';
        $out .= '</select></div>';
        $out .= '<div class="field"><label for="' . $prefix . '-co">Company</label><select id="' . $prefix . '-co" name="company">';
        $out .= '<option value="">All companies</option>';
        foreach (companies() as $co) {
            $out .= '<option value="' . esc($co, 'attr') . '"' . ((string) $company === $co ? ' selected' : '') . '>' . esc($co) . '</option>';
        }

        return $out . '</select></div>';
    };

    $kinds = [
        'instruction' => [
            'label' => 'Rule for the assistant',
            'badge' => 'badge-kind-acknowledge',
            'hint'  => 'Sent with every request. The model usually follows it, but nothing checks.',
            'eg'    => 'Never promise a delivery date.',
        ],
        'handoff' => [
            'label' => 'Always hand to a person',
            'badge' => 'badge-kind-handoff',
            'hint'  => 'A word or phrase. If the employee mentions it, the assistant gives no advice and routes the ticket. The app enforces this, not the model.',
            'eg'    => 'payroll',
        ],
        'block' => [
            'label' => 'Never say',
            'badge' => 'badge-kind-suggestion',
            'hint'  => 'A word or phrase the reply must not contain. A reply that does is replaced before anyone sees it. The app enforces this, not the model.',
            'eg'    => 'refund',
        ],
    ];

    $byKind = array_fill_keys(array_keys($kinds), []);
    foreach ($rules as $rule) {
        $byKind[$rule['kind']][] = $rule;
    }
?>

<a href="/admin/departments" class="back-link"><?= icon('chevron-left', 14) ?> Back to departments</a>

<div class="page-header">
    <div>
        <h1><?= esc($department['name']) ?>: assistant knowledge</h1>
        <div class="subtitle">
            <?php if ($isGlobal): ?>
                Articles and guardrails here apply to every department, on top of each department's own.
            <?php else: ?>
                Short articles the assistant may answer from, and the rules it has to keep. Only the articles that match a ticket are sent with it.
            <?php endif ?>
        </div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<h3 class="section-title"><?= icon('search', 16) ?> Test it</h3>
<div class="form-card wide">
    <form action="<?= $base ?>/knowledge" method="get" class="row-form">
        <input type="text" name="try" value="<?= esc($try) ?>" maxlength="500" placeholder="Type a request the way an employee would, e.g. I can't log in to the portal">
        <button type="submit" class="btn btn-sm btn-secondary"><?= icon('search', 15) ?> See what gets sent</button>
    </form>

    <?php if ($preview !== null): ?>
        <div class="field-hint">For that request the assistant would receive:</div>
        <?php if ($preview['articles'] === []): ?>
            <div class="note-strip"><?= icon('flag', 15) ?> <span>No articles match, so it would give no advice and route the ticket. Add keywords to an article if it should have matched.</span></div>
        <?php else: ?>
            <ol>
                <?php foreach ($preview['articles'] as $a): ?>
                    <li>
                        <strong><?= esc($a['title']) ?></strong>
                        <?php if ($a['department_id'] === null && ! $isGlobal): ?><span class="badge-outline">company-wide</span><?php endif ?>
                        <?php if (isset($a['score'])): ?><span class="badge-outline">match <?= esc(number_format((float) $a['score'], 2)) ?></span><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
        <?php if ($preview['handoff'] !== null): ?>
            <div class="note-strip"><?= icon('shield', 15) ?> <span>Mentions the hand-off topic <strong><?= esc($preview['handoff']) ?></strong>, so no advice is given whatever the model says.</span></div>
        <?php endif ?>
        <?php if ($preview['blocked'] !== null): ?>
            <div class="note-strip"><?= icon('shield', 15) ?> <span>If the assistant wrote this, it would be replaced: it contains <strong><?= esc($preview['blocked']) ?></strong>.</span></div>
        <?php endif ?>
        <?php if (count($preview['routing'] ?? []) > 1): ?>
            <div class="field-hint">Raised with <?= esc($department['name']) ?>, the assistant would check it against these teams and may move it:</div>
            <ol>
                <?php foreach ($preview['routing'] as $i => $team): ?>
                    <li>
                        <strong><?= esc(\App\Libraries\RoutingDirectory::label($team)) ?></strong>
                        <?php if ($i === 0): ?><span class="badge-outline">their pick</span><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php elseif ($department['id'] !== null): ?>
            <div class="field-hint">No other team's "Handles" matches this, so it would stay with <?= esc($department['name']) ?>.</div>
        <?php endif ?>
    <?php endif ?>
</div>

<h3 class="section-title"><?= icon('inbox', 16) ?> Articles</h3>

<div class="form-card wide">
    <form action="<?= $base ?>/knowledge" method="post">
        <?= csrf_field() ?>
        <div class="dept-grid">
            <div class="field">
                <label for="new-title">Title</label>
                <input type="text" id="new-title" name="title" maxlength="<?= (int) $limits['title'] ?>" value="<?= esc(old('title')) ?>" placeholder="VPN keeps disconnecting" required>
            </div>
            <div class="field">
                <label for="new-keywords">Other words people use</label>
                <input type="text" id="new-keywords" name="keywords" maxlength="<?= (int) $limits['keywords'] ?>" value="<?= esc(old('keywords')) ?>" placeholder="remote access, forticlient, drops, offline">
            </div>
        </div>
        <div class="field">
            <label for="new-body">What to tell them</label>
            <textarea id="new-body" name="body" rows="5" maxlength="<?= (int) $limits['body'] ?>" placeholder="One problem per article. The steps, in order, exactly as your team would give them." required><?= esc(old('body')) ?></textarea>
            <div class="field-hint">Up to <?= number_format((int) $limits['body']) ?> characters. One problem per article works best: the assistant only receives the two or three that match a ticket.</div>
        </div>
        <div class="dept-grid reach"><?= $reach('new', old('audience'), old('company')) ?></div>
        <div class="field-hint reach-hint">Staff only: the assistant never uses it, and your team sees it beside matching tickets. Company: only people from that company get it.</div>
        <button type="submit" class="btn btn-sm"><?= icon('plus', 15) ?> Add article</button>
    </form>
</div>

<?php if ($articles === []): ?>
    <div class="empty-state">
        <?= spot('book') ?>
        <div>No articles yet<?= $isGlobal ? '' : ' — until there are, the assistant never suggests a fix for this department' ?>.</div>
    </div>
<?php endif ?>

<?php
    $attached = [];
    foreach ($files as $f) {
        if (! empty($f['article_id'])) {
            $attached[(int) $f['article_id']][] = $f;
        }
    }
?>
<?php foreach ($articles as $a): ?>
    <section class="dept-card <?= (int) $a['is_active'] === 1 ? '' : 'is-off' ?>">
        <form action="/admin/departments/knowledge/<?= (int) $a['id'] ?>" method="post">
            <?= csrf_field() ?>
            <div class="dept-grid">
                <div class="field">
                    <label for="t-<?= (int) $a['id'] ?>">Title</label>
                    <input type="text" id="t-<?= (int) $a['id'] ?>" name="title" maxlength="<?= (int) $limits['title'] ?>" value="<?= esc($a['title']) ?>" required>
                </div>
                <div class="field">
                    <label for="k-<?= (int) $a['id'] ?>">Other words people use</label>
                    <input type="text" id="k-<?= (int) $a['id'] ?>" name="keywords" maxlength="<?= (int) $limits['keywords'] ?>" value="<?= esc($a['keywords'] ?? '') ?>">
                </div>
            </div>
            <div class="field">
                <label for="b-<?= (int) $a['id'] ?>">What to tell them</label>
                <textarea id="b-<?= (int) $a['id'] ?>" name="body" rows="4" maxlength="<?= (int) $limits['body'] ?>" required><?= esc($a['body']) ?></textarea>
            </div>
            <div class="dept-grid reach"><?= $reach('a' . (int) $a['id'], $a['audience'] ?? null, $a['company'] ?? null) ?></div>
            <div class="kb-attached">
                <?php foreach ($attached[(int) $a['id']] ?? [] as $f): ?>
                    <a class="kb-attached-file" href="<?= esc(\App\Libraries\KnowledgeFiles::url($f), 'attr') ?>" target="_blank" rel="noopener" title="<?= esc($f['original_name'], 'attr') ?>">
                        <?php if (\App\Libraries\KnowledgeFiles::isImage($f)): ?>
                            <img src="<?= esc(\App\Libraries\KnowledgeFiles::url($f), 'attr') ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="kb-attached-ext"><?= esc(strtoupper((string) $f['extension'])) ?></span>
                        <?php endif ?>
                        <span><?= esc($f['title']) ?></span>
                    </a>
                <?php endforeach ?>
                <label class="btn-chip kb-attach">
                    <input type="file" name="file" form="ka-<?= (int) $a['id'] ?>" accept=".pdf,.docx,.xlsx,.doc,.xls,.pptx,.txt,.md,.csv,.jpg,.jpeg,.png,.webp" onchange="this.closest('label').classList.add('is-busy'); this.form.submit()">
                    <?= icon('plus', 15) ?> Attach file or image
                </label>
                <span class="kb-attached-hint">Sent along whenever the assistant answers with this article</span>
            </div>
            <div class="card-foot">
                <label class="kb-choice">
                    <input type="checkbox" name="is_active" value="1" <?= (int) $a['is_active'] === 1 ? 'checked' : '' ?>>
                    <span>In use</span>
                </label>
                <a href="/admin/departments/knowledge/<?= (int) $a['id'] ?>/history" class="btn-chip"><?= icon('history', 15) ?>
                    History<?= ($revisions[(int) $a['id']] ?? 0) > 0 ? ' (' . (int) $revisions[(int) $a['id']] . ')' : '' ?>
                </a>
                <?php if (($citedCount[(int) $a['id']] ?? 0) > 0): ?>
                    <span class="badge-outline">quoted on <?= (int) $citedCount[(int) $a['id']] ?> ticket<?= (int) $citedCount[(int) $a['id']] === 1 ? '' : 's' ?></span>
                <?php endif ?>
                <span class="card-foot-end">
                    <button type="submit" form="kd-<?= (int) $a['id'] ?>" class="btn-chip is-danger"><?= icon('trash', 15) ?> Delete</button>
                    <button type="submit" class="btn btn-sm"><?= icon('check', 15) ?> Save</button>
                </span>
            </div>
        </form>
        <form id="ka-<?= (int) $a['id'] ?>" action="<?= $base ?>/files" method="post" enctype="multipart/form-data" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="ai_use" value="none">
            <input type="hidden" name="shareable" value="1">
            <input type="hidden" name="article_id" value="<?= (int) $a['id'] ?>">
            <input type="hidden" name="audience" value="<?= esc($a['audience'] ?? 'everyone', 'attr') ?>">
            <input type="hidden" name="company" value="<?= esc((string) ($a['company'] ?? ''), 'attr') ?>">
        </form>
        <form id="kd-<?= (int) $a['id'] ?>" action="/admin/departments/knowledge/<?= (int) $a['id'] ?>/delete" method="post"
              onsubmit="return confirm('Delete this article?')" hidden>
            <?= csrf_field() ?>
        </form>
    </section>
<?php endforeach ?>

<?php
    $useLabels = [
        'none'  => 'Don\'t read it',
        'learn' => 'Learn from it',
        'rules' => 'Rules to follow',
    ];
    $articleOptions = static function (array $articles, $selected): string {
        $out = '<option value="">None</option>';
        foreach ($articles as $a) {
            $out .= '<option value="' . (int) $a['id'] . '"' . ((int) $selected === (int) $a['id'] ? ' selected' : '') . '>' . esc($a['title']) . '</option>';
        }
        return $out;
    };
?>

<h3 class="section-title" id="documents"><?= icon('book', 16) ?> Documents and images</h3>

<div class="form-card wide kb-upload">
    <form action="<?= $base ?>/files" method="post" enctype="multipart/form-data" data-kb-form>
        <?= csrf_field() ?>
        <div class="kb-upload-top">
            <label class="kb-drop">
                <input type="file" name="file" required accept=".pdf,.docx,.xlsx,.doc,.xls,.pptx,.txt,.md,.csv,.jpg,.jpeg,.png,.webp" data-kb-file>
                <span class="kb-drop-ico"><?= icon('download', 20) ?></span>
                <span class="kb-drop-text"><b data-kb-name>Choose a file</b><small>PDF, Word, Excel, text, CSV or an image, up to 10 MB</small></span>
            </label>
            <div class="field">
                <label for="kb-title">Name</label>
                <input type="text" id="kb-title" name="title" maxlength="<?= (int) $limits['title'] ?>" value="<?= esc(old('title')) ?>" placeholder="Leave blank to use the file name">
            </div>
        </div>

        <div class="kb-uses">
            <fieldset class="kb-use">
                <legend>The assistant should</legend>
                <?php foreach ($useLabels as $value => $label): ?>
                    <label class="kb-choice">
                        <input type="radio" name="ai_use" value="<?= $value ?>" <?= (old('ai_use') ?: 'learn') === $value ? 'checked' : '' ?>>
                        <span><?= esc($label) ?></span>
                    </label>
                <?php endforeach ?>
            </fieldset>
            <fieldset class="kb-use">
                <legend>Handing it out</legend>
                <label class="kb-choice">
                    <input type="checkbox" name="shareable" value="1" <?= old('shareable') ? 'checked' : '' ?> data-kb-share>
                    <span>Send it to people who ask for it</span>
                </label>
                <div class="kb-share-more" data-kb-share-more>
                    <input type="text" name="send_when" maxlength="<?= (int) $limits['keywords'] ?>" value="<?= esc(old('send_when')) ?>" placeholder="When to send it, e.g. leave form, apply for leave, vacation request" aria-label="When to send it">
                    <?php if ($articles !== []): ?>
                        <select name="article_id" aria-label="Send it with an article">
                            <?= str_replace('>None<', '>Not tied to an article<', $articleOptions($articles, old('article_id'))) ?>
                        </select>
                    <?php endif ?>
                </div>
            </fieldset>
        </div>

        <div class="dept-grid reach"><?= $reach('kb', old('audience'), old('company')) ?></div>
        <button type="submit" class="btn btn-sm" data-kb-submit><?= icon('plus', 15) ?> Upload</button>
    </form>
</div>

<?php if ($files !== []): ?>
    <div class="kb-files">
        <?php foreach ($files as $f): ?>
            <?php
                $fid    = (int) $f['id'];
                $failed = $f['read_status'] === 'failed';
                $isImg  = \App\Libraries\KnowledgeFiles::isImage($f);
                $href   = \App\Libraries\KnowledgeFiles::url($f);
            ?>
            <details class="kb-file<?= $failed ? ' is-failed' : '' ?>">
                <summary>
                    <span class="kb-file-ico"><?php if ($isImg): ?><img src="<?= esc($href, 'attr') ?>" alt="" loading="lazy"><?php else: ?><?= esc(strtoupper((string) $f['extension'])) ?><?php endif ?></span>
                    <span class="kb-file-main">
                        <b><?= esc($f['title']) ?></b>
                        <small><?= esc($f['original_name']) ?>, <?= esc(\App\Libraries\KnowledgeFiles::sizeLabel((int) $f['size'])) ?></small>
                    </span>
                    <span class="kb-file-tags">
                        <?php if ($f['ai_use'] === 'learn'): ?><span class="kb-tag"><?= icon('sparkle', 12) ?> Learns</span><?php endif ?>
                        <?php if ($f['ai_use'] === 'rules'): ?><span class="kb-tag"><?= icon('shield', 12) ?> Rules</span><?php endif ?>
                        <?php if (($f['audience'] ?? '') === 'staff'): ?><span class="kb-tag"><?= icon('shield', 12) ?> Staff only</span><?php endif ?>
                        <?php if (! empty($f['company'])): ?><span class="kb-tag"><?= company_logo($f['company'], null, 14) ?><?= esc($f['company']) ?></span><?php endif ?>
                        <?php if ((int) $f['shareable'] === 1): ?><span class="kb-tag is-share"><?= icon('send', 12) ?> Sent on request</span><?php endif ?>
                    </span>
                    <span class="kb-file-note"><?= $failed ? icon('flag', 13) . ' ' : '' ?><?= esc((string) ($f['read_note'] ?? '')) ?></span>
                </summary>
                <div class="kb-file-body">
                    <form action="/admin/departments/files/<?= $fid ?>" method="post" class="kb-file-form">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="kf-t-<?= $fid ?>">Name</label>
                            <input type="text" id="kf-t-<?= $fid ?>" name="title" maxlength="<?= (int) $limits['title'] ?>" value="<?= esc($f['title']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="kf-u-<?= $fid ?>">The assistant should</label>
                            <select id="kf-u-<?= $fid ?>" name="ai_use">
                                <?php foreach ($useLabels as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $f['ai_use'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="kf-w-<?= $fid ?>">When to send it</label>
                            <input type="text" id="kf-w-<?= $fid ?>" name="send_when" maxlength="<?= (int) $limits['keywords'] ?>" value="<?= esc($f['send_when'] ?? '') ?>">
                        </div>
                        <?php if ($articles !== []): ?>
                            <div class="field">
                                <label for="kf-a-<?= $fid ?>">Send with article</label>
                                <select id="kf-a-<?= $fid ?>" name="article_id"><?= $articleOptions($articles, $f['article_id']) ?></select>
                            </div>
                        <?php endif ?>
                        <?= $reach('kf' . $fid, $f['audience'] ?? null, $f['company'] ?? null) ?>
                        <label class="kb-choice">
                            <input type="checkbox" name="shareable" value="1" <?= (int) $f['shareable'] === 1 ? 'checked' : '' ?>>
                            <span>Send it to people who ask for it</span>
                        </label>
                        <div class="kb-file-actions">
                            <a class="btn btn-secondary btn-sm" href="<?= esc($href, 'attr') ?>" target="_blank" rel="noopener"><?= icon('download', 14) ?> Open</a>
                            <button type="submit" class="btn btn-sm"><?= icon('check', 14) ?> Save and read again</button>
                        </div>
                    </form>
                    <form action="/admin/departments/files/<?= $fid ?>/delete" method="post" onsubmit="return confirm('Delete this file? What the assistant learned from it is removed too.')">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn is-danger" title="Delete file" aria-label="Delete <?= esc($f['title'], 'attr') ?>"><?= icon('trash', 15) ?></button>
                    </form>
                </div>
            </details>
        <?php endforeach ?>
    </div>
<?php endif ?>

<script>
(function () {
    var form = document.querySelector('[data-kb-form]');
    if (!form) return;
    var input = form.querySelector('[data-kb-file]');
    var name = form.querySelector('[data-kb-name]');
    var share = form.querySelector('[data-kb-share]');
    var more = form.querySelector('[data-kb-share-more]');
    var submit = form.querySelector('[data-kb-submit]');
    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        name.textContent = f ? f.name : 'Choose a file';
        if (f && f.size > 10485760) { alert('That file is larger than 10 MB.'); input.value = ''; name.textContent = 'Choose a file'; }
    });
    function sync() { more.hidden = !share.checked; }
    share.addEventListener('change', sync);
    sync();
    form.addEventListener('submit', function () { submit.disabled = true; submit.classList.add('is-busy'); submit.lastChild.textContent = ' Uploading and reading...'; });
})();
</script>

<h3 class="section-title"><?= icon('shield', 16) ?> Guardrails</h3>

<div class="form-card wide">
    <form action="<?= $base ?>/guardrails" method="post" class="row-form">
        <?= csrf_field() ?>
        <select name="kind" required>
            <?php foreach ($kinds as $key => $k): ?>
                <option value="<?= esc($key) ?>" <?= old('kind') === $key ? 'selected' : '' ?>><?= esc($k['label']) ?></option>
            <?php endforeach ?>
        </select>
        <input type="text" name="value" maxlength="300" value="<?= esc(old('value')) ?>" placeholder="payroll" required>
        <button type="submit" class="btn btn-sm"><?= icon('plus', 15) ?> Add guardrail</button>
    </form>
    <div class="field-hint">
        Words and phrases match whole words, ignoring case. End one with * to match any ending: <strong>salar*</strong> catches salary and salaries.
    </div>
</div>

<?php foreach ($kinds as $key => $k): ?>
    <div class="side-panel">
        <h3><span class="badge-kind <?= esc($k['badge']) ?>"><?= esc($k['label']) ?></span></h3>
        <div class="field-hint"><?= esc($k['hint']) ?> Example: <em><?= esc($k['eg']) ?></em></div>
        <?php if ($byKind[$key] === []): ?>
            <div class="field-hint">None yet.</div>
        <?php else: ?>
            <div class="role-chips" style="margin-top: 12px;">
                <?php foreach ($byKind[$key] as $rule): ?>
                    <form action="/admin/departments/guardrails/<?= (int) $rule['id'] ?>/delete" method="post" class="role-chip">
                        <?= csrf_field() ?>
                        <span><?= esc($rule['value']) ?></span>
                        <button type="submit" class="chip-x" title="Remove" aria-label="Remove guardrail">&times;</button>
                    </form>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
<?php endforeach ?>

<?= $this->endSection() ?>
