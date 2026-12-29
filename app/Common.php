<?php

if (! function_exists('departments')) {

    function departments(): array
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $fallback = ['IT', 'HR', 'TQA', 'Reports/WFM', 'Technical', 'Compliance', 'Operations'];

        try {
            $names = (new \App\Models\DepartmentModel())->names();
            $cached = $names === [] ? $fallback : $names;
        } catch (\Throwable $e) {
            $cached = $fallback;
        }

        return $cached;
    }
}

if (! function_exists('ticket_categories')) {
    function ticket_categories(): array
    {
        return [
            'Common Request',
            'Special Request',
            'Small-Scale Request',
            'Mid-Scale Request',
            'Large-Scale Request',
        ];
    }
}

if (! function_exists('companies')) {
    function companies(): array
    {
        $raw = (string) (env('COMPANIES') ?: 'Nais Corp,Kinect,TPC Consolidated');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return match ($role) {
            'superadmin'  => 'Super Admin',
            'supervisor'  => 'Supervisor',
            'team_leader' => 'Team Leader',
            'agent'       => 'Agent',
            default        => 'Requester',
        };
    }
}

if (! function_exists('priorities')) {
    function priorities(): array
    {
        return ['Low', 'Medium', 'High', 'Urgent'];
    }
}

if (! function_exists('is_ymd_date')) {
    function is_ymd_date(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}

if (! function_exists('format_duration')) {
    // minutes as "45 min", "3.5 hours" or "2.1 days"
    function format_duration(?float $minutes): string
    {
        if ($minutes === null) {
            return 'No data yet';
        }

        if ($minutes < 60) {
            return max(0, (int) round($minutes)) . ' min';
        }

        if ($minutes < 2880) {
            return round($minutes / 60, 1) . ' hours';
        }

        return round($minutes / 1440, 1) . ' days';
    }
}

if (! function_exists('ticket_department')) {

    function ticket_department(array $fields): string
    {
        return $fields['Responsible Department'] ?? $fields['Submitting Department'] ?? '';
    }
}

if (! function_exists('resolve_base_department')) {

    function resolve_base_department(string $ticketDepartment): string
    {
        $raw = trim($ticketDepartment);

        if ($raw === '') {
            return '';
        }

        $aliases = [
            'au operation team'                 => 'Operations',
            'operations team and support team'  => 'Operations',
            'compliance hq'                     => 'Compliance',
            'reports/wfm'                       => 'Reports/WFM',
            'wfm'                               => 'Reports/WFM',
        ];

        $key = strtolower($raw);

        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        foreach (departments() as $dept) {
            if (stripos($raw, $dept) === 0) {
                return $dept;
            }
        }

        return $raw;
    }
}

if (! function_exists('render_message')) {

    function render_message(array $msg): string
    {
        ob_start();
        include APPPATH . 'Views/tickets/_message.php';

        return (string) ob_get_clean();
    }
}

if (! function_exists('unread_notifications')) {
    function unread_notifications(): int
    {
        $user = current_user();

        if ($user === null) {
            return 0;
        }

        try {
            return (new \App\Models\NotificationModel())->unreadCount((int) $user['id']);
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('current_user')) {

    function current_user(): ?array
    {
        return session()->get('isLoggedIn') ? session()->get('user') : null;
    }
}

if (! function_exists('brand_mark')) {

    function brand_mark(int $size = 32): string
    {
        return '<svg class="brand-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . chick_ticket_paths('var(--mark-ticket, #2f6fe0)', 'var(--mark-eye, #14213d)')
            . '</svg>';
    }
}

if (! function_exists('chick_ticket_paths')) {

    function chick_ticket_paths(string $ticket, string $eye): string
    {
        return '<path d="M5 7H27A3 3 0 0 1 30 10V13A3 3 0 0 0 30 19V22A3 3 0 0 1 27 25H5A3 3 0 0 1 2 22V19A3 3 0 0 0 2 13V10A3 3 0 0 1 5 7Z" fill="' . $ticket . '"/>'
            . '<path d="M23 9.6V22.4" stroke="#ffffff" stroke-width="1.6" stroke-dasharray="1.6 2" stroke-linecap="round" opacity="0.6"/>'
            . '<path d="M12.2 10.9C11.7 9.3 12.7 8.3 14.1 8.7" stroke="#ffc93c" stroke-width="1.7" stroke-linecap="round"/>'
            . '<circle cx="12.6" cy="16.6" r="6" fill="#ffc93c"/>'
            . '<path d="M8.7 17.7C10.2 19.8 12.3 19.9 13.4 18.6" stroke="#e8a400" stroke-width="1.3" stroke-linecap="round"/>'
            . '<circle cx="14.4" cy="15.2" r="1.1" fill="' . $eye . '"/>'
            . '<path d="M18.1 15.9L21.2 17.1L18.1 18.3Z" fill="#ff8a34"/>';
    }
}

if (! function_exists('palette_for')) {

    function palette_for(?string $email): string
    {
        $domain = strtolower(trim((string) substr((string) strrchr((string) $email, '@'), 1)));
        $labels = $domain === '' ? [] : explode('.', $domain);

        return match (true) {
            in_array('echoglobal', $labels, true) => 'echo',
            in_array('naiscorp', $labels, true)   => 'nais',
            default                               => 'covau',
        };
    }
}

if (! function_exists('current_palette')) {

    function current_palette(): ?string
    {
        $user = current_user();

        return $user === null ? null : palette_for($user['email'] ?? '');
    }
}

if (! function_exists('brand')) {
    // returns the cached brand config for this copy
    function brand(): \Config\Brand
    {
        static $brand = null;

        return $brand ??= new \Config\Brand();
    }
}

if (! function_exists('brand_name')) {
    function brand_name(): string
    {
        return brand()->name;
    }
}

if (! function_exists('brand_lockup')) {
    // logo plus name, or the wordmark logo alone
    function brand_lockup(int $size = 32): string
    {
        $b = brand();

        if ($b->logo === '') {
            return brand_mark($size) . '<span class="brand-text">' . esc($b->name) . '</span>';
        }

        $src = esc(asset($b->logo), 'attr');
        $alt = esc($b->company ?: $b->name, 'attr');

        if ($b->logoHasWordmark) {
            return '<img class="brand-logo brand-logo-wordmark" src="' . $src . '" alt="' . $alt . '" height="' . $size . '">'
                . '<span class="brand-suffix">' . esc($b->short) . '</span>';
        }

        return '<img class="brand-logo" src="' . $src . '" alt="' . $alt . '" height="' . $size . '">'
            . '<span class="brand-text">' . esc($b->name) . '</span>';
    }
}

if (! function_exists('brand_css')) {
    // brand stylesheet, loaded after style.css so its tokens win
    function brand_css(): string
    {
        $sheet = brand()->stylesheet;
        $out   = $sheet === '' ? '' : '<link rel="stylesheet" href="' . esc(asset($sheet), 'attr') . '">';

        return $out . '<link rel="stylesheet" href="' . esc(asset('css/theme.css'), 'attr') . '">';
    }
}

if (! function_exists('theme_head')) {

    function theme_head(): string
    {
        $b       = brand();
        $palette = current_palette();
        $known   = json_encode($palette);
        $icons   = json_encode([
            'covau' => asset('favicon-covau.svg'),
            'echo'  => asset('favicon-echo.svg'),
            'nais'  => asset('favicon-nais.svg'),
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $icon = $b->icon !== ''
            ? '<link rel="icon" type="image/png" href="' . esc(asset($b->icon), 'attr') . '">'
            : '<link rel="icon" type="image/svg+xml" id="uhd-favicon" href="' . esc(asset('favicon-' . ($palette ?? 'covau') . '.svg'), 'attr') . '">';

        return $icon . "\n" . <<<HTML
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap">
        <script>
        (function () {
            var el = document.documentElement;
            try {
                var saved = localStorage.getItem('uhd-theme');
                var t = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                el.setAttribute('data-theme', t);
            } catch (e) {}
            var p = {$known};
            try {
                if (p) { localStorage.setItem('uhd-palette', p); } else { p = localStorage.getItem('uhd-palette'); }
                if (localStorage.getItem('uhd-sidebar') === 'collapsed') { el.setAttribute('data-sidebar', 'collapsed'); }
            } catch (e) {}
            if (['covau', 'echo', 'nais'].indexOf(p) < 0) { p = 'covau'; }
            el.setAttribute('data-palette', p);
            var icons = {$icons};
            var fav = document.getElementById('uhd-favicon');
            if (fav && icons[p]) { fav.setAttribute('href', icons[p]); }
        })();
        </script>
        HTML;
    }
}

if (! function_exists('theme_toggle_script')) {

    function theme_toggle_script(): string
    {
        return <<<HTML
        <script>
        (function () {
            function flip() {
                var el = document.documentElement;
                var next = el.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                el.setAttribute('data-theme', next);
                try { localStorage.setItem('uhd-theme', next); } catch (e) {}
            }
            document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
                b.addEventListener('click', flip);
            });
            document.querySelectorAll('[data-sidebar-toggle]').forEach(function (b) {
                function sync() {
                    var shut = document.documentElement.getAttribute('data-sidebar') === 'collapsed';
                    b.setAttribute('aria-expanded', shut ? 'false' : 'true');
                    b.setAttribute('aria-label', shut ? 'Expand menu' : 'Collapse menu');
                    b.setAttribute('title', shut ? 'Expand menu' : 'Collapse menu');
                }
                b.addEventListener('click', function () {
                    var el = document.documentElement;
                    var shut = el.getAttribute('data-sidebar') !== 'collapsed';
                    if (shut) { el.setAttribute('data-sidebar', 'collapsed'); } else { el.removeAttribute('data-sidebar'); }
                    try { localStorage.setItem('uhd-sidebar', shut ? 'collapsed' : 'open'); } catch (e) {}
                    sync();
                });
                sync();
            });
            var eye = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
            var shut = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-2.6 3.6"/><path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M2 2l20 20"/></svg>';
            document.querySelectorAll('input[type="password"]').forEach(function (input) {
                if (input.closest('.pw-field')) return;
                var wrap = document.createElement('span');
                wrap.className = 'pw-field';
                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pw-eye';
                function draw() {
                    var hidden = input.type === 'password';
                    btn.innerHTML = hidden ? eye : shut;
                    btn.setAttribute('aria-label', hidden ? 'Show password' : 'Hide password');
                    btn.setAttribute('title', hidden ? 'Show password' : 'Hide password');
                    btn.setAttribute('aria-pressed', hidden ? 'false' : 'true');
                }
                btn.addEventListener('click', function () {
                    input.type = input.type === 'password' ? 'text' : 'password';
                    draw();
                    input.focus();
                });
                draw();
                wrap.appendChild(btn);
                if (input.form) {
                    input.form.addEventListener('submit', function () { input.type = 'password'; draw(); });
                }
            });
        })();
        </script>
        HTML;
    }
}

if (! function_exists('theme_toggle')) {

    function theme_toggle(string $extra = ''): string
    {
        $cls = trim('theme-toggle ' . $extra);
        $sun  = icon('sun', 16);
        $moon = icon('moon', 16);
        return <<<HTML
        <button type="button" class="{$cls}" data-theme-toggle aria-label="Toggle dark mode">
            <span class="ico-sun">{$moon}</span>
            <span class="ico-moon">{$sun}</span>
            <span class="lbl"></span>
        </button>
        HTML;
    }
}

if (! function_exists('icon')) {

    function icon(string $name, int $size = 18): string
    {
        $paths = [
            'dashboard' => '<rect x="3.5" y="3.5" width="7.5" height="7.5" rx="2"/><rect x="13" y="3.5" width="7.5" height="7.5" rx="2"/><rect x="3.5" y="13" width="7.5" height="7.5" rx="2"/><rect x="13" y="13" width="7.5" height="7.5" rx="2"/>',
            'ticket' => '<path d="M3.5 8.5c0-1.66 1.34-3 3-3h11c1.66 0 3 1.34 3 3v1.2a1.8 1.8 0 000 3.6v1.2c0 1.66-1.34 3-3 3h-11c-1.66 0-3-1.34-3-3v-1.2a1.8 1.8 0 000-3.6V8.5z"/><path d="M12 6v2M12 16v2M12 10.8v2.4"/>',
            'user-plus' => '<circle cx="9.5" cy="8" r="3.4"/><path d="M3 19.5c0-3.4 2.9-5.8 6.5-5.8s6.5 2.4 6.5 5.8"/><path d="M19 8v6M16 11h6"/>',
            'users' => '<circle cx="8.5" cy="8" r="3"/><path d="M2.8 19c0-3 2.5-5.2 5.7-5.2S14.2 16 14.2 19"/><circle cx="16.5" cy="8.6" r="2.4"/><path d="M15 13.9c2.6.2 4.5 2.2 4.5 5"/>',
            'logout' => '<path d="M9 3.5H6.5c-1.1 0-2 .9-2 2v13c0 1.1.9 2 2 2H9"/><path d="M14 16.5l4.5-4.5-4.5-4.5"/><path d="M18.2 12H9"/>',
            'search' => '<circle cx="10.2" cy="10.2" r="6.2"/><path d="M19 19l-4.3-4.3"/>',
            'send' => '<path d="M3 11l16.5-7.5L13 20l-2.5-6.5L3 11z"/><path d="M10.5 13.5L16 8"/>',
            'chevron-left' => '<path d="M14.5 5l-7 7 7 7"/>',
            'sort' => '<path d="M7 9l4-4 4 4M7 15l4 4 4-4"/>',
            'sort-asc' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
            'sort-desc' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
            'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
            'flag' => '<path d="M6 3v18"/><path d="M6 4.5h10l-2.5 3.5L16 11.5H6"/>',
            'assign' => '<circle cx="12" cy="8.2" r="3.4"/><path d="M5 20c0-3.5 3-6 7-6s7 2.5 7 6"/>',
            'inbox' => '<path d="M3.5 12h4.2l1.6 2.6h5.4l1.6-2.6h4.2"/><path d="M6 6.5h12L20.5 12v6a1.5 1.5 0 01-1.5 1.5H5A1.5 1.5 0 013.5 18v-6L6 6.5z"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'mail' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/>',
            'lock' => '<rect x="5" y="10.5" width="14" height="9" rx="2"/><path d="M8 10.5V7.5a4 4 0 018 0v3"/>',
            'building' => '<rect x="4" y="3.5" width="16" height="17" rx="1.5"/><path d="M8 8h2M14 8h2M8 12h2M14 12h2M8 16h2M14 16h2"/>',
            'shield' => '<path d="M12 3.5l7 3v5.2c0 4.6-3 7.9-7 9-4-1.1-7-4.4-7-9V6.5l7-3z"/><path d="M9 12l2 2 4-4.2"/>',
            'check' => '<path d="M4.5 12.5l5 5 10-11"/>',
            'edit' => '<path d="M4 20l.9-3.6L16.4 5 19 7.6 7.5 19.1 4 20z"/>',
            'download' => '<path d="M12 3.5v11.4"/><path d="M7.5 10.5l4.5 4.5 4.5-4.5"/><path d="M4.5 18.5h15"/>',
            'trend' => '<path d="M3.5 16l5-5.5 4 3.5 6.5-7.5"/><path d="M14.5 6.5h4.5v4.5"/>',
            'department' => '<path d="M4 20V6.5a1.5 1.5 0 011.5-1.5h5A1.5 1.5 0 0112 6.5V20"/><path d="M12 11h6.5A1.5 1.5 0 0120 12.5V20"/><path d="M7 9h2M7 13h2M15 15h2"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.5M12 19v2.5M4.4 4.4l1.8 1.8M17.8 17.8l1.8 1.8M2.5 12H5M19 12h2.5M4.4 19.6l1.8-1.8M17.8 6.2l1.8-1.8"/>',

            'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M18.5 15.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7.7-1.8z"/>',
            'moon' => '<path d="M19 14.5A7.5 7.5 0 019.5 5a1 1 0 00-1.3-1.2A8.5 8.5 0 1020.2 15.8 1 1 0 0019 14.5z"/>',
            'sidebar' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><path d="M9.5 4.5v15"/><path d="M15.5 10l-2 2 2 2"/>',
            'bars' => '<path d="M4 20h16"/><rect x="5.5" y="11" width="3" height="6.5" rx="1"/><rect x="10.5" y="6.5" width="3" height="11" rx="1"/><rect x="15.5" y="13.5" width="3" height="4" rx="1"/>',
            'pie' => '<path d="M12 3.5a8.5 8.5 0 108.5 8.5H12V3.5z"/><path d="M15 3.9A8.5 8.5 0 0120.1 9H15V3.9z"/>',
            'gauge' => '<path d="M4.5 16.5a7.5 7.5 0 1115 0"/><path d="M12 16.5l3.5-4.5"/>',
            'trash' => '<path d="M4.5 6.5h15"/><path d="M9.5 6.5V4.5h5v2"/><path d="M6.5 6.5l.8 12.2a1.5 1.5 0 001.5 1.3h6.4a1.5 1.5 0 001.5-1.3l.8-12.2"/><path d="M10 10.5v6M14 10.5v6"/>',
            'power' => '<path d="M12 3.5v8"/><path d="M7.2 6.5a7 7 0 109.6 0"/>',
            'chevron-down' => '<path d="M6 9.5l6 6 6-6"/>',
            'filter' => '<path d="M4 5.5h16l-6.2 7.3v5.4l-3.6 1.8v-7.2L4 5.5z"/>',
            'tag' => '<path d="M3.5 12.2V4.8c0-.7.6-1.3 1.3-1.3h7.4l8.3 8.3-8.7 8.7-8.3-8.3z"/><circle cx="8.2" cy="8.2" r="1.4"/>',
            'route' => '<circle cx="6" cy="18" r="2.2"/><circle cx="18" cy="6" r="2.2"/><path d="M8.2 18h7.3a3 3 0 000-6h-7a3 3 0 010-6h7.3"/>',
            'cpu' => '<rect x="6.5" y="6.5" width="11" height="11" rx="1.5"/><rect x="9.5" y="9.5" width="5" height="5"/><path d="M9.5 3.5v3M14.5 3.5v3M9.5 17.5v3M14.5 17.5v3M3.5 9.5h3M3.5 14.5h3M17.5 9.5h3M17.5 14.5h3"/>',
            'book' => '<path d="M4.5 5.5c2.6-1.2 5.1-1.2 7.5 0v14c-2.4-1.2-4.9-1.2-7.5 0v-14z"/><path d="M12 5.5c2.4-1.2 4.9-1.2 7.5 0v14c-2.6-1.2-5.1-1.2-7.5 0"/>',
        ];

        $body = $paths[$name] ?? $paths['ticket'];

        return <<<SVG
        <svg width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">{$body}</svg>
        SVG;
    }
}

if (! function_exists('asset')) {
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;

        if (\App\Controllers\AssetController::resolve($path) !== null) {
            return '/static/' . $path . '?v=' . filemtime($file);
        }

        return '/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (! function_exists('format_day')) {
    // day first date like 26 Nov 2026
    function format_day(?string $value): string
    {
        $t = $value ? strtotime($value) : false;

        return $t ? date('j M Y', $t) : '';
    }
}

if (! function_exists('format_when')) {
    // day first date and time with the zone, like 26 Nov 2026, 1:51 PM PHT
    function format_when(?string $value): string
    {
        $t = $value ? strtotime($value) : false;

        return $t ? date('j M Y, g:i A', $t) . ' ' . brand()->timezoneLabel : '';
    }
}
