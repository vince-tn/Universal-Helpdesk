<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
        $tab   = '';
        $where = uri_string();
        if (preg_match('#^tickets/(\d+)$#', $where, $m) === 1) {
            $tab = 'Ticket #' . $m[1];
        } else {
            foreach (['tickets/new' => 'New ticket', 'tickets' => 'Tickets', 'notifications' => 'Notifications', 'reports' => 'Reports', 'rooms' => 'Room bookings', 'account' => 'Account', 'admin/users' => 'Staff', 'admin/access' => 'Sign-up access', 'admin/departments' => 'Departments', 'admin/knowledge-review' => 'Knowledge review', 'admin/sla' => 'SLA targets'] as $prefix => $label) {
                if ($where === $prefix || str_starts_with($where, $prefix . '/')) {
                    $tab = $label;
                    break;
                }
            }
        }
    ?>
    <title><?= esc(($tab !== '' ? $tab . ' | ' : '') . brand_name()) ?></title>
    <?= theme_head() ?>
    <link rel="stylesheet" href="<?= esc(asset('css/style.css')) ?>">
    <?= brand_css() ?>
</head>
<body>
    <?php
        $user = current_user();
        $here = uri_string();
        $link = static function (string $href, string $iconName, string $label, bool $active, string $extra = '') {
            return '<a href="' . esc($href, 'attr') . '" class="' . ($active ? 'active' : '') . '" title="' . esc($label, 'attr') . '">'
                . icon($iconName)
                . '<span class="nav-label">' . esc($label) . '</span>'
                . $extra
                . '</a>';
        };
    ?>
    <?php $unread = unread_notifications(); ?>
    <header class="m-top">
        <button type="button" class="m-burger" data-drawer-open aria-label="Open menu" aria-controls="app-sidebar" aria-expanded="false"><?= icon('menu', 22) ?></button>
        <a class="m-brand" href="/tickets"><?= brand_lockup(26) ?></a>
        <?= theme_toggle('m-theme') ?>
    </header>
    <div class="m-scrim" data-drawer-close hidden></div>
    <div class="app-shell">
        <aside class="sidebar" id="app-sidebar">
            <div class="sidebar-head">
                <a class="brand" href="/tickets" title="<?= esc(brand_name(), 'attr') ?>">
                    <?= brand_lockup(30) ?>
                </a>
                <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Collapse menu" aria-expanded="true">
                    <?= icon('sidebar', 18) ?>
                </button>
            </div>
            <?php if (stripos(brand_name(), brand()->tagline) === false): ?>
                <div class="tagline"><?= esc(brand()->tagline) ?></div>
            <?php endif ?>

            <nav>
                <?= $link('/tickets', 'dashboard', $user['role'] === 'requester' ? 'My Tickets' : 'Dashboard', $here === 'tickets') ?>
                <?= $link('/tickets/new', 'plus', 'New Ticket', $here === 'tickets/new') ?>
                <?= $link('/rooms', 'building', 'Room bookings', str_starts_with($here, 'rooms')) ?>

                <?= $link('/notifications', 'mail', 'Notifications', $here === 'notifications', $unread > 0 ? '<span class="nav-badge">' . ($unread > 99 ? '99+' : $unread) . '</span>' : '') ?>

                <?php if ($user['role'] === 'superadmin'): ?>
                    <div class="nav-section-label"><span>Administration</span></div>
                    <?= $link('/reports', 'trend', 'Reports', $here === 'reports') ?>
                    <?= $link('/admin/users', 'users', 'Manage Staff', str_starts_with($here, 'admin/users')) ?>
                    <?= $link('/admin/access', 'lock', 'Sign-up Access', str_starts_with($here, 'admin/access')) ?>
                    <?= $link('/admin/departments', 'department', 'Departments', str_starts_with($here, 'admin/departments')) ?>
                    <?= $link('/admin/knowledge-review', 'check', 'Knowledge review', str_starts_with($here, 'admin/knowledge-review')) ?>
                    <?= $link('/admin/sla', 'clock', 'SLA targets', str_starts_with($here, 'admin/sla')) ?>
                <?php elseif (\App\Libraries\Org::canOpenAdmin($user)): ?>
                    <div class="nav-section-label"><span>Your departments</span></div>
                    <?php if (in_array($user['role'], ['supervisor', 'team_leader'], true)): ?>
                        <?= $link('/reports', 'trend', 'Reports', $here === 'reports') ?>
                    <?php endif ?>
                    <?= $link('/admin/departments', 'department', 'Departments & AI knowledge', str_starts_with($here, 'admin/departments')) ?>
                    <?= $link('/admin/knowledge-review', 'check', 'Knowledge review', str_starts_with($here, 'admin/knowledge-review')) ?>
                <?php else: ?>
                    <?php $knowledgeDept = \App\Libraries\Org::knowledgeOnlyDepartment($user); ?>
                    <?php if ($knowledgeDept !== null): ?>
                        <div class="nav-section-label"><span>Your department</span></div>
                        <?= $link('/admin/departments/' . (int) $knowledgeDept['id'] . '/knowledge', 'inbox', 'AI knowledge', str_starts_with($here, 'admin/departments')) ?>
                    <?php endif ?>
                <?php endif ?>
            </nav>

            <div class="sidebar-spacer"></div>

            <div class="user-card">
                <a class="who" href="/account" title="<?= esc(($user['name'] ?? '') . ' - your account', 'attr') ?>">
                    <div class="user-avatar"><?= esc(strtoupper(substr($user['name'] ?? '?', 0, 1))) ?><?= company_logo($user['company'] ?? null, $user['email'] ?? null, 18, false) ?></div>
                    <div class="who-text">
                        <div class="name"><?= esc($user['name'] ?? '') ?></div>
                        <div class="role"><?= esc(role_label((string) ($user['role'] ?? ''))) ?><?= $user['department'] ? ' · ' . esc($user['department']) : '' ?></div>
                    </div>
                </a>
                <div class="user-actions">
                    <?= theme_toggle() ?>
                    <form class="logout-form" action="/logout" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="logout-btn" title="Log out"><?= icon('logout') ?> <span class="nav-label">Log out</span></button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="main">
            <?= $this->renderSection('content') ?>
        </main>
    </div>
    <nav class="m-bar" aria-label="Quick links">
        <a href="/tickets" class="<?= $here === 'tickets' ? 'active' : '' ?>"><?= icon('dashboard', 20) ?><span><?= $user['role'] === 'requester' ? 'Tickets' : 'Home' ?></span></a>
        <a href="/rooms" class="<?= str_starts_with($here, 'rooms') ? 'active' : '' ?>"><?= icon('building', 20) ?><span>Rooms</span></a>
        <a href="/tickets/new" class="m-new <?= $here === 'tickets/new' ? 'active' : '' ?>" aria-label="New ticket"><span class="m-new-btn"><?= icon('plus', 24) ?></span><span>New</span></a>
        <a href="/notifications" class="<?= $here === 'notifications' ? 'active' : '' ?>"><?= icon('mail', 20) ?><span>Alerts</span><?= $unread > 0 ? '<b class="m-badge">' . ($unread > 99 ? '99+' : $unread) . '</b>' : '' ?></a>
        <a href="/account" class="<?= str_starts_with($here, 'account') ? 'active' : '' ?>"><?= icon('user', 20) ?><span>Account</span></a>
    </nav>
    <?= theme_toggle_script() ?>
    <script>
    (function () {
        function closeMenus(except) {
            document.querySelectorAll('details.menu[open]').forEach(function (d) { if (d !== except) d.removeAttribute('open'); });
        }
        document.addEventListener('click', function (e) { closeMenus(e.target.closest ? e.target.closest('details.menu') : null); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenus(null); });
        var root = document.documentElement;
        var burger = document.querySelector('[data-drawer-open]');
        var scrim = document.querySelector('.m-scrim');
        function drawer(open) {
            if (open) { root.setAttribute('data-drawer', 'open'); } else { root.removeAttribute('data-drawer'); }
            if (burger) { burger.setAttribute('aria-expanded', open ? 'true' : 'false'); }
            if (scrim) { scrim.hidden = !open; }
            if (open) { var first = document.querySelector('#app-sidebar nav a'); if (first) { setTimeout(function () { first.focus({ preventScroll: true }); }, 60); } }
        }
        if (burger) { burger.addEventListener('click', function () { drawer(root.getAttribute('data-drawer') !== 'open'); }); }
        if (scrim) { scrim.addEventListener('click', function () { drawer(false); }); }
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.getAttribute('data-drawer') === 'open') { drawer(false); if (burger) burger.focus(); } });
        window.addEventListener('resize', function () { if (window.innerWidth > 760) drawer(false); });
    })();
    </script>
</body>
</html>
