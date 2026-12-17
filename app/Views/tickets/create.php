<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Submit a New Ticket</h1>
        <div class="subtitle">Describe it in your own words and we will route it to the right team.</div>
    </div>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error"><?= icon('flag', 16) ?> <?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<div class="form-card">
    <form action="/tickets" method="post" id="ticket-form">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="requester_name">Requester Name</label>
                <input type="text" id="requester_name" value="<?= esc($user['name']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="requester_email">Requester Email</label>
                <input type="email" id="requester_email" value="<?= esc($user['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="submitting_department">Which team should handle it?</label>
                <select id="submitting_department" name="submitting_department" required>
                    <option value="">Select a team...</option>
                    <?php foreach ($roles as $d): ?>
                        <option value="<?= esc($d['name']) ?>" <?= (old('submitting_department') ?: ($room > 0 ? 'Operations' : '')) === $d['name'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>

            <div class="form-group">
                <label for="submitting_role">Sub-team</label>
                <select id="submitting_role" name="submitting_role" data-selected="<?= esc(old('submitting_role')) ?>">
                    <option value="">Select a team first...</option>
                </select>
                <div class="field-hint" id="role-hint">Optional. Not sure? Pick your best guess. The assistant double-checks and moves the ticket if it belongs elsewhere.</div>
            </div>

            <?php if ($roomName !== ''): ?>
                <input type="hidden" name="service_key" value="ops-room">
                <input type="hidden" name="svc[room]" value="<?= esc($roomName) ?>">
                <div class="form-group span-2">
                    <div class="note-strip"><?= icon('building', 14) ?> Reporting an issue with <?= esc($roomName) ?>.</div>
                </div>
            <?php endif ?>

            <div class="form-group span-2">
                <label for="request_description">Describe your request</label>

                <textarea id="request_description" name="request_description" rows="7" required
                    placeholder="What do you need? Include what you've already tried and any deadline."><?= esc(old('request_description')) ?></textarea>

                <div class="composer-rich" id="rich" hidden>
                    <div class="rt-toolbar" role="toolbar" aria-label="Formatting">
                        <button type="button" data-cmd="bold" title="Bold (Ctrl+B)"><b>B</b></button>
                        <button type="button" data-cmd="italic" title="Italic (Ctrl+I)"><i>I</i></button>
                        <button type="button" data-cmd="underline" title="Underline (Ctrl+U)"><u>U</u></button>
                        <span class="rt-sep"></span>
                        <button type="button" data-cmd="insertUnorderedList" title="Bulleted list">&bull;&nbsp;List</button>
                        <button type="button" data-cmd="insertOrderedList" title="Numbered list">1.&nbsp;List</button>
                        <span class="rt-sep"></span>
                        <button type="button" data-cmd="createLink" title="Add a link"><?= icon('mail', 14) ?> Link</button>
                        <button type="button" id="rt-image" title="Attach a screenshot"><?= icon('download', 14) ?> Image</button>
                        <span class="rt-spacer"></span>
                        <span class="rt-hint">Paste screenshots straight in</span>
                    </div>

                    <div class="rt-surface" id="rt-surface" contenteditable="true" role="textbox" aria-multiline="true"
                         aria-label="Describe your request"
                         data-placeholder="What do you need? Include what you've already tried, any error message, and a deadline if there is one."></div>

                    <input type="file" id="rt-file" accept="image/png,image/jpeg,image/gif,image/webp,.pdf,.doc,.docx,.xls,.xlsx,.csv" hidden>
                    <input type="hidden" name="request_html" id="request_html">
                </div>

                <div class="field-hint" id="rt-status">
                    Screenshots help a lot. Paste one in, or drag it onto the box. Images, PDF, Word, Excel or CSV, up to 10MB each.
                </div>
            </div>

            <details class="more-options span-2" <?= old('needed_by') || old('requested_for') || old('watchers') ? 'open' : '' ?>>
                <summary>More options <span>Deadline, raising it for someone else, CC</span></summary>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="needed_by">Needed by</label>
                        <input type="date" id="needed_by" name="needed_by" value="<?= esc(old('needed_by')) ?>" min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label for="requested_for">Raising it for someone else?</label>
                        <input type="email" id="requested_for" name="requested_for" value="<?= esc(old('requested_for')) ?>" maxlength="190" placeholder="colleague@company.com" autocomplete="off">
                    </div>
                    <div class="form-group span-2">
                        <label for="watchers">CC colleagues</label>
                        <input type="text" id="watchers" name="watchers" value="<?= esc(old('watchers')) ?>" maxlength="1000" placeholder="name@company.com, other@company.com" autocomplete="off">
                        <div class="field-hint">Up to 10, separated by commas. They get updates but cannot reply.</div>
                    </div>
                </div>
            </details>
        </div>

        <button type="submit" class="btn" id="ticket-submit"><?= icon('send', 16) ?> Submit Ticket</button>
    </form>
</div>

<script>window.UHD_ROLES = <?= json_encode(array_column($roles, 'roles', 'name'), JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script>
(function () {
    var dept = document.getElementById('submitting_department');
    var role = document.getElementById('submitting_role');
    var hint = document.getElementById('role-hint');
    if (!dept || !role) return;

    var defaultHint = hint ? hint.textContent : '';

    function showHandles() {
        if (!hint) return;
        var picked = role.options[role.selectedIndex];
        var handles = picked ? (picked.getAttribute('data-handles') || '') : '';
        hint.textContent = handles ? 'Handles ' + handles + '.' : defaultHint;
    }

    function fill() {
        var list = (window.UHD_ROLES || {})[dept.value] || [];
        var want = role.getAttribute('data-selected') || '';
        role.innerHTML = '';
        var blank = document.createElement('option');
        blank.value = '';
        blank.textContent = list.length ? 'Not sure, let the assistant decide' : 'Select a team first...';
        role.appendChild(blank);
        list.forEach(function (r) {
            var o = document.createElement('option');
            o.value = r.name;
            o.textContent = r.name;
            o.setAttribute('data-handles', r.handles || '');
            if (r.name === want) o.selected = true;
            role.appendChild(o);
        });
        role.disabled = list.length === 0;
        showHandles();
    }

    dept.addEventListener('change', function () { role.setAttribute('data-selected', ''); fill(); });
    role.addEventListener('change', showHandles);
    fill();
})();
</script>

<script>
(function () {
    var textarea = document.getElementById('request_description');
    var rich     = document.getElementById('rich');
    var surface  = document.getElementById('rt-surface');
    var hidden   = document.getElementById('request_html');
    var form     = document.getElementById('ticket-form');
    var status   = document.getElementById('rt-status');
    var picker   = document.getElementById('rt-file');
    if (!rich || !surface || !form) return;

    var CSRF_NAME = <?= json_encode(csrf_token()) ?>;
    var CSRF_HASH = <?= json_encode(csrf_hash()) ?>;
    var DEFAULT_HINT = status ? status.textContent : '';

    textarea.hidden = true;
    textarea.removeAttribute('required');
    rich.hidden = false;

    if (textarea.value.trim() !== '') {
        surface.textContent = textarea.value;
    }

    function setStatus(message, kind) {
        if (!status) return;
        status.textContent = message || DEFAULT_HINT;
        status.className = 'field-hint' + (kind ? ' is-' + kind : '');
    }

    rich.querySelectorAll('[data-cmd]').forEach(function (btn) {
        btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
        btn.addEventListener('click', function () {
            var cmd = btn.getAttribute('data-cmd');
            surface.focus();
            if (cmd === 'createLink') {
                var url = window.prompt('Link to where?', 'https://');
                if (!url) return;
                document.execCommand('createLink', false, url);
                return;
            }
            document.execCommand(cmd, false, null);
        });
    });

    function upload(file) {
        if (!file) return;
        var isImage = (file.type || '').indexOf('image/') === 0;
        if (!isImage && !/\.(pdf|docx?|xlsx?|csv)$/i.test(file.name || '')) {
            setStatus('You can attach images, PDF, Word, Excel or CSV files.', 'error');
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            setStatus('That file is larger than 10MB. Please attach a smaller one.', 'error');
            return;
        }

        setStatus('Uploading ' + (file.name || 'image') + '…', 'busy');

        var body = new FormData();
        body.append('image', file);
        body.append(CSRF_NAME, CSRF_HASH);

        fetch('/tickets/attachments', {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    setStatus(data && data.error ? data.error : 'That image could not be uploaded.', 'error');
                    return;
                }
                surface.focus();

                if (data.kind === 'file') {
                    var a = document.createElement('a');
                    a.href = data.url;
                    a.textContent = 'Attachment: ' + (data.name || file.name || 'file');
                    insert(a);
                } else {
                    var img = document.createElement('img');
                    img.src = data.url;
                    img.alt = file.name || 'attachment';
                    insert(img);
                }
                setStatus('');
            })
            .catch(function () {
                setStatus('That image could not be uploaded — check your connection and try again.', 'error');
            });
    }

    function insert(node) {
        var sel = window.getSelection();
        if (!sel || !sel.rangeCount || !surface.contains(sel.anchorNode)) {
            surface.appendChild(node);
        } else {
            var range = sel.getRangeAt(0);
            range.deleteContents();
            range.insertNode(node);
            range.setStartAfter(node);
            range.collapse(true);
            sel.removeAllRanges();
            sel.addRange(range);
        }
        surface.appendChild(document.createElement('br'));
    }

    if (picker) {
        document.getElementById('rt-image').addEventListener('click', function () { picker.click(); });
        picker.addEventListener('change', function () {
            Array.prototype.forEach.call(picker.files, upload);
            picker.value = '';
        });
    }

    surface.addEventListener('paste', function (e) {
        var items = (e.clipboardData || window.clipboardData).items || [];
        var handled = false;

        for (var i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image/') === 0) {
                var file = items[i].getAsFile();
                if (file) { upload(file); handled = true; }
            }
        }

        if (handled) { e.preventDefault(); return; }

        e.preventDefault();
        var text = (e.clipboardData || window.clipboardData).getData('text/plain');
        document.execCommand('insertText', false, text);
    });

    ['dragenter', 'dragover'].forEach(function (type) {
        surface.addEventListener(type, function (e) { e.preventDefault(); surface.classList.add('is-dropping'); });
    });
    ['dragleave', 'drop'].forEach(function (type) {
        surface.addEventListener(type, function (e) { e.preventDefault(); surface.classList.remove('is-dropping'); });
    });
    surface.addEventListener('drop', function (e) {
        var files = (e.dataTransfer || {}).files || [];
        Array.prototype.forEach.call(files, upload);
    });

    form.addEventListener('submit', function (e) {
        hidden.value = surface.innerHTML;

        var plain = (surface.innerText || '').replace(/\s+/g, ' ').trim();
        var hasImage = surface.querySelector('img') !== null;

        if (plain.length < 10 && !hasImage) {
            e.preventDefault();
            setStatus('Please describe your request in a bit more detail — at least a sentence.', 'error');
            surface.focus();
            return;
        }

        textarea.value = plain;

        var btn = document.getElementById('ticket-submit');
        if (btn) { btn.disabled = true; btn.classList.add('is-busy'); }
    });
})();
</script>

<?= $this->endSection() ?>
