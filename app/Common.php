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
        $raw = (string) (env('COMPANIES') ?: 'Nais Corp,Kinect,TPC Consolidated,Echo Global');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
}

if (! function_exists('company_key')) {
    function company_key(?string $company, ?string $email = null): ?string
    {
        $name = strtolower(trim((string) $company));

        foreach (['kinect' => 'kinect', 'nais' => 'nais', 'covau' => 'covau', 'tpc' => 'tpc', 'echo' => 'echo'] as $needle => $key) {
            if ($name !== '' && str_contains($name, $needle)) {
                return $key;
            }
        }

        $domain = strtolower(trim((string) substr((string) strrchr((string) $email, '@'), 1)));

        if ($domain === '') {
            return null;
        }

        $labels = explode('.', $domain);

        return match (true) {
            preg_grep('/^kinect/', $labels) !== []   => 'kinect',
            preg_grep('/^nais/', $labels) !== []     => 'nais',
            in_array('covau', $labels, true)          => 'covau',
            preg_grep('/^tpc/', $labels) !== []      => 'tpc',
            preg_grep('/^echoglobal/', $labels) !== [] => 'echo',
            default                                   => null,
        };
    }
}

if (! function_exists('company_logo')) {
    function company_logo(?string $company, ?string $email = null, int $size = 18, bool $decorative = true): string
    {
        $key = company_key($company, $email);

        if ($key === null || ! is_file(FCPATH . 'brand/companies/' . $key . '.png')) {
            return '';
        }

        $names = ['kinect' => 'Kinect', 'nais' => 'Nais Corp', 'covau' => 'CovaU', 'tpc' => 'TPC Consolidated', 'echo' => 'Echo Global'];

        return '<img class="co-logo" src="' . esc(asset('brand/companies/' . $key . '.png'), 'attr') . '" width="' . $size . '" height="' . $size . '" alt="' . ($decorative ? '' : esc($names[$key], 'attr')) . '" title="' . esc($names[$key], 'attr') . '" loading="lazy" decoding="async">';
    }
}

if (! function_exists('company_logos')) {
    function company_logos(int $size = 28, bool $picker = false): string
    {
        $out = '';

        foreach (['Kinect', 'Nais Corp', 'CovaU', 'TPC Consolidated', 'Echo Global'] as $name) {
            $logo = company_logo($name, null, $size, ! $picker);

            if ($picker && $logo !== '') {
                $key  = company_key($name);
                $logo = '<button type="button" class="co-pick" data-palette-pick="' . esc($key, 'attr') . '" aria-pressed="false" aria-label="' . esc('Use ' . $name . ' colours', 'attr') . '">' . $logo . '</button>';
            }
            $out .= $logo;
        }

        return $out;
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return match ($role) {
            'superadmin'  => 'Super Admin',
            'supervisor'  => 'Operational Manager',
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
        static $n = 0;
        $n++;

        return '<svg class="brand-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . untick_mark_paths('var(--mark-ticket, #2f6fe0)', 'ut' . $n)
            . '</svg>';
    }
}

if (! function_exists('untick_mark_paths')) {

    function untick_mark_paths(string $fill, string $id = 'ut'): string
    {
        return '<defs><clipPath id="' . $id . 'c"><circle cx="16" cy="16" r="5.9"/></clipPath><mask id="' . $id . 'm" maskUnits="userSpaceOnUse" x="0" y="0" width="32" height="32"><path d="M7.5 4H24.5A5 5 0 0 1 29.5 9V12.6A3.4 3.4 0 0 0 29.5 19.4V23A5 5 0 0 1 24.5 28H7.5A5 5 0 0 1 2.5 23V19.4A3.4 3.4 0 0 0 2.5 12.6V9A5 5 0 0 1 7.5 4Z" fill="#fff"/><circle cx="16" cy="16" r="5.9" fill="#000"/><ellipse cx="16" cy="16" rx="10.4" ry="3.5" transform="rotate(-24 16 16)" fill="none" stroke="#000" stroke-width="2.1"/><path d="M5.6 16A10.4 3.5 0 0 0 26.4 16" transform="rotate(-24 16 16)" fill="none" stroke="#fff" stroke-width="2.1" clip-path="url(#' . $id . 'c)"/></mask></defs><rect width="32" height="32" fill="' . $fill . '" mask="url(#' . $id . 'm)"/>';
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
            preg_grep('/^kinect/', $labels) !== [] => 'kinect',
            preg_grep('/^tpc/', $labels) !== []    => 'tpc',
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

if (! function_exists('spot')) {

    function spot(string $name): string
    {
        $art = [
            'inbox' => '<path d="M22 58l12-30h52l12 30v20a6 6 0 0 1-6 6H28a6 6 0 0 1-6-6z" class="sp-fill"/><path d="M22 58h22l5 9h22l5-9h22" class="sp-line"/><path d="M34 28h52" class="sp-line"/><path d="M84 6l-22 8 9 3 3 9z" class="sp-accent"/><path d="M71 17l-10 13" class="sp-dash"/>',
            'rooms' => '<rect x="34" y="34" width="52" height="26" rx="13" class="sp-fill"/><rect x="34" y="34" width="52" height="26" rx="13" class="sp-line"/><rect x="40" y="18" width="12" height="10" rx="3" class="sp-accent"/><rect x="68" y="18" width="12" height="10" rx="3" class="sp-soft"/><rect x="40" y="66" width="12" height="10" rx="3" class="sp-soft"/><rect x="68" y="66" width="12" height="10" rx="3" class="sp-soft"/><rect x="18" y="42" width="10" height="10" rx="3" class="sp-soft"/><rect x="92" y="42" width="10" height="10" rx="3" class="sp-soft"/><path d="M50 47h20" class="sp-line"/>',
            'done' => '<path d="M4 5H23A3 3 0 0 1 26 8V10.4A2.6 2.6 0 0 0 26 15.6V18A3 3 0 0 1 23 21H4A3 3 0 0 1 1 18V15.6A2.6 2.6 0 0 0 1 10.4V8A3 3 0 0 1 4 5Z" transform="translate(24 14) scale(2.6)" class="sp-fill"/><path d="M9.56 11.54L12 13.98L17.94 8.04L20.06 10.16L12 18.22L7.44 13.66Z" transform="translate(24 14) scale(2.6)" class="sp-cut"/><path d="M-3.94 -1.06L-1.5 1.38L4.44 -4.56L6.56 -2.44L-1.5 5.62L-6.06 1.06Z" transform="translate(100 74) rotate(26) scale(1.3)" class="sp-accent"/><path d="M14 22l3 3M17 22l-3 3M104 14l2 2M106 14l-2 2" class="sp-line"/>',
            'book' => '<path d="M60 26c-10-7-24-8-36-5v52c12-3 26-2 36 5 10-7 24-8 36-5V21c-12-3-26-2-36 5z" class="sp-fill"/><path d="M60 26c-10-7-24-8-36-5v52c12-3 26-2 36 5 10-7 24-8 36-5V21c-12-3-26-2-36 5zM60 26v52" class="sp-line"/><path d="M76 20v22l5-4 5 4V19" class="sp-accent"/><path d="M32 36h18M32 45h18M32 54h12M68 54h18M68 63h14" class="sp-soft-line"/>',
            'people' => '<circle cx="46" cy="36" r="12" class="sp-fill"/><path d="M24 78c0-14 10-22 22-22s22 8 22 22" class="sp-fill"/><circle cx="46" cy="36" r="12" class="sp-line"/><path d="M24 78c0-14 10-22 22-22s22 8 22 22" class="sp-line"/><circle cx="76" cy="40" r="9" class="sp-soft"/><path d="M64 78c1-11 6-17 14-18" class="sp-soft-line"/><circle cx="90" cy="66" r="11" class="sp-accent"/><path d="M90 61v10M85 66h10" class="sp-on-accent"/>',
            'history' => '<circle cx="60" cy="48" r="30" class="sp-fill"/><path d="M34 34a30 30 0 1 1-4 18" class="sp-line"/><path d="M28 24v12h12" class="sp-line"/><path d="M60 32v16l11 7" class="sp-accent-line"/>',
            'org' => '<rect x="22" y="40" width="22" height="40" rx="3" class="sp-soft"/><rect x="48" y="20" width="26" height="60" rx="3" class="sp-fill"/><rect x="48" y="20" width="26" height="60" rx="3" class="sp-line"/><rect x="78" y="48" width="20" height="32" rx="3" class="sp-soft"/><path d="M55 30h4M63 30h4M55 40h4M63 40h4M55 50h4M63 50h4" class="sp-line"/><rect x="56" y="64" width="10" height="16" rx="2" class="sp-accent"/>',
        ];

        return '<svg class="spot" width="120" height="96" viewBox="0 0 120 96" fill="none" aria-hidden="true">' . ($art[$name] ?? $art['inbox']) . '</svg>';
    }
}

if (! function_exists('person_chip')) {

    function person_chip(?string $name, ?string $email = null): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '<span class="cell-muted">—</span>';
        }

        $parts    = preg_split('/\s+/', $name) ?: [$name];
        $initials = strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : ''));
        $hue      = crc32(strtolower($name)) % 360;
        $logo     = $email === null ? '' : company_logo(null, $email, 14, false);

        return '<span class="person' . ($logo !== '' ? ' has-co' : '') . '" title="' . esc($name, 'attr') . '"><i class="person-dot" style="--h:' . $hue . '" aria-hidden="true">' . esc($initials) . '</i>' . $logo . '<span>' . esc($name) . '</span></span>';
    }
}

if (! function_exists('dept_icon')) {

    function dept_icon(?string $dept, int $size = 14): string
    {
        $d = strtolower((string) $dept);

        return icon(match (true) {
            preg_match('/\bit\b/', $d) === 1 || str_contains($d, 'tech') || str_contains($d, 'system') => 'cpu',
            preg_match('/\bhr\b/', $d) === 1 || str_contains($d, 'human') || str_contains($d, 'people') => 'users',
            str_contains($d, 'facilit') || str_contains($d, 'admin') || str_contains($d, 'office') => 'building',
            str_contains($d, 'financ') || str_contains($d, 'account') || str_contains($d, 'payroll') => 'trend',
            default => 'department',
        }, $size);
    }
}

if (! function_exists('room_art')) {

    function room_art(array $room, int $size = 44): string
    {
        $name = strtolower((string) ($room['name'] ?? ''));
        $fits = (int) ($room['capacity'] ?? 0);
        $set  = (string) ($room['layout'] ?? '');
        $kind = match (true) {
            in_array($set, ['huddle', 'meeting', 'board', 'training', 'booth'], true) => $set,
            str_contains($name, 'train') || str_contains($name, 'class') => 'training',
            str_contains($name, 'board') || str_contains($name, 'conference') => 'board',
            str_contains($name, 'phone') || str_contains($name, 'booth') || str_contains($name, 'focus') || ($fits > 0 && $fits <= 2) => 'booth',
            str_contains($name, 'huddle') || ($fits > 0 && $fits <= 5) => 'huddle',
            $fits >= 12 => 'training',
            default => 'meeting',
        };
        $art = [
            'huddle'   => '<circle cx="24" cy="24" r="9" class="ra-table"/><circle cx="24" cy="9" r="3.6" class="ra-seat"/><circle cx="37" cy="31" r="3.6" class="ra-seat"/><circle cx="11" cy="31" r="3.6" class="ra-seat"/>',
            'meeting'  => '<rect x="12" y="15" width="24" height="18" rx="3" class="ra-table"/><rect x="15" y="7" width="7" height="5" rx="1.5" class="ra-seat"/><rect x="26" y="7" width="7" height="5" rx="1.5" class="ra-seat"/><rect x="15" y="36" width="7" height="5" rx="1.5" class="ra-seat"/><rect x="26" y="36" width="7" height="5" rx="1.5" class="ra-seat"/>',
            'board'    => '<rect x="6" y="18" width="36" height="12" rx="6" class="ra-table"/><rect x="9" y="10" width="6" height="5" rx="1.5" class="ra-seat"/><rect x="21" y="10" width="6" height="5" rx="1.5" class="ra-seat"/><rect x="33" y="10" width="6" height="5" rx="1.5" class="ra-seat"/><rect x="9" y="33" width="6" height="5" rx="1.5" class="ra-seat"/><rect x="21" y="33" width="6" height="5" rx="1.5" class="ra-seat"/><rect x="33" y="33" width="6" height="5" rx="1.5" class="ra-seat"/>',
            'training' => '<rect x="10" y="5" width="28" height="5" rx="1.5" class="ra-screen"/><rect x="8" y="16" width="14" height="5" rx="1.5" class="ra-table"/><rect x="26" y="16" width="14" height="5" rx="1.5" class="ra-table"/><rect x="8" y="26" width="14" height="5" rx="1.5" class="ra-table"/><rect x="26" y="26" width="14" height="5" rx="1.5" class="ra-table"/><rect x="8" y="36" width="14" height="5" rx="1.5" class="ra-table"/><rect x="26" y="36" width="14" height="5" rx="1.5" class="ra-table"/>',
            'booth'    => '<rect x="10" y="6" width="28" height="36" rx="4" class="ra-room"/><rect x="16" y="12" width="16" height="9" rx="2" class="ra-table"/><circle cx="24" cy="31" r="4.5" class="ra-seat"/>',
        ];

        return '<svg class="room-art is-' . $kind . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" fill="none" aria-hidden="true">' . $art[$kind] . '</svg>';
    }
}

if (! function_exists('auth_brand')) {

    function auth_brand(): string
    {
        $b = brand();

        if ($b->logo !== '') {
            return '<div class="auth-brand">' . brand_lockup(34) . '</div>';
        }

        $rest = trim((string) preg_replace('/^' . preg_quote($b->short, '/') . '/i', '', $b->name));

        return '<div class="auth-brand auth-wordmark">' . brand_mark(42)
            . '<span class="auth-word"><b>' . esc($b->short) . '</b>'
            . ($rest !== '' ? ' <span>' . esc($rest) . '</span>' : '') . '</span></div>';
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
            'kinect' => asset('favicon-kinect.svg'),
            'tpc'    => asset('favicon-tpc.svg'),
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $icon = $b->icon !== ''
            ? '<link rel="icon" type="image/png" href="' . esc(asset($b->icon), 'attr') . '">'
            : '<link rel="icon" type="image/svg+xml" id="uhd-favicon" href="' . esc(asset('favicon-' . ($palette ?? 'covau') . '.svg'), 'attr') . '">';

        return $icon . "\n" . <<<HTML
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@300..800&display=swap">
        <script>
        (function () {
            var el = document.documentElement;
            try {
                var saved = localStorage.getItem('uhd-theme');
                var t = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                el.setAttribute('data-theme', t);
            } catch (e) {}
            var p = {$known};
            var pick = null;
            var ok = ['covau', 'echo', 'nais', 'kinect', 'tpc'];
            try {
                if (p) { localStorage.setItem('uhd-palette', p); } else { p = localStorage.getItem('uhd-palette'); }
                pick = localStorage.getItem('uhd-palette-pick');
                if (localStorage.getItem('uhd-sidebar') === 'collapsed') { el.setAttribute('data-sidebar', 'collapsed'); }
            } catch (e) {}
            if (ok.indexOf(p) < 0) { p = 'covau'; }
            var icons = {$icons};
            window.uhdAutoPalette = p;
            window.uhdPalette = function (name) {
                if (ok.indexOf(name) < 0) { name = window.uhdAutoPalette; }
                el.setAttribute('data-palette', name);
                var fav = document.getElementById('uhd-favicon');
                if (fav && icons[name]) { fav.setAttribute('href', icons[name]); }
            };
            window.uhdPalette(ok.indexOf(pick) >= 0 ? pick : p);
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
            var picks = document.querySelectorAll('[data-palette-pick]');
            function picked() { try { return localStorage.getItem('uhd-palette-pick'); } catch (e) { return null; } }
            function syncPicks() {
                var cur = picked();
                picks.forEach(function (x) { x.setAttribute('aria-pressed', x.getAttribute('data-palette-pick') === cur ? 'true' : 'false'); });
            }
            picks.forEach(function (b) {
                b.addEventListener('click', function () {
                    var key = b.getAttribute('data-palette-pick');
                    var next = picked() === key ? null : key;
                    try { if (next) { localStorage.setItem('uhd-palette-pick', next); } else { localStorage.removeItem('uhd-palette-pick'); } } catch (e) {}
                    if (window.uhdPalette) { window.uhdPalette(next); }
                    syncPicks();
                });
            });
            syncPicks();
            document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
                b.addEventListener('click', function (e) { flip(); if (e.detail > 0) b.blur(); });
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
            document.addEventListener('submit', function (e) {
                var f = e.target;
                if (e.defaultPrevented || f.hasAttribute('data-no-busy') || (f.getAttribute('method') || '').toLowerCase() !== 'post') { return; }
                var b = e.submitter || f.querySelector('button[type="submit"], button:not([type])');
                if (!b || !b.classList.contains('btn')) { return; }
                b.classList.add('is-busy');
                b.setAttribute('aria-busy', 'true');
                setTimeout(function () { b.classList.remove('is-busy'); b.removeAttribute('aria-busy'); }, 8000);
            });
            window.addEventListener('pageshow', function () {
                document.querySelectorAll('.is-busy').forEach(function (b) { b.classList.remove('is-busy'); b.removeAttribute('aria-busy'); });
            });
            document.querySelectorAll('[data-flash]').forEach(function (el) {
                var h1 = document.querySelector('.main .page-header h1');
                if (h1) {
                    var row = h1.parentNode.classList.contains('page-title') ? h1.parentNode : null;
                    if (!row) {
                        row = document.createElement('div');
                        row.className = 'page-title';
                        h1.parentNode.insertBefore(row, h1);
                        row.appendChild(h1);
                    }
                    row.appendChild(el);
                }
                var extra = Math.max(0, el.textContent.trim().length - 40);
                el.style.animationDuration = Math.min(9, 4.8 + extra * 0.04).toFixed(2) + 's';
                el.classList.add('is-placed');
            });
            document.querySelectorAll('[data-hello]').forEach(function (el) {
                var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                el.addEventListener('animationend', function (e) { if (e.animationName === 'hello') el.remove(); });
                if (still) setTimeout(function () { el.remove(); }, 5000);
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
        <button type="button" class="{$cls}" data-theme-toggle aria-label="Toggle dark mode" title="Light or dark mode">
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
            'thumb-up' => '<path d="M7.5 10.5V20h-3a1 1 0 01-1-1v-7.5a1 1 0 011-1h3z"/><path d="M7.5 10.5l3.6-6.3a1.9 1.9 0 013.5 1.3l-.7 3.5h4.6a2 2 0 012 2.3l-1.2 6.5a2.4 2.4 0 01-2.4 2.2H7.5"/>',
            'thumb-down' => '<path d="M7.5 13.5V4h-3a1 1 0 00-1 1v7.5a1 1 0 001 1h3z"/><path d="M7.5 13.5l3.6 6.3a1.9 1.9 0 003.5-1.3l-.7-3.5h4.6a2 2 0 002-2.3l-1.2-6.5a2.4 2.4 0 00-2.4-2.2H7.5"/>',
            'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M8 14h2M12 14h2M8 17h2"/>',
            'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
            'refresh' => '<path d="M20 11a8 8 0 0 0-14.3-4.9L4 8"/><path d="M4 3.5V8h4.5"/><path d="M4 13a8 8 0 0 0 14.3 4.9L20 16"/><path d="M20 20.5V16h-4.5"/>',
            'history' => '<path d="M3.5 12a8.5 8.5 0 1 0 2.5-6"/><path d="M3 4v4.5h4.5"/><path d="M12 7.5V12l3 2"/>',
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
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'user' => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.8 19.5c1.3-3.3 4-4.9 7.2-4.9s5.9 1.6 7.2 4.9"/>',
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
