<?= $this->extend('templates/layout') ?>

<?= $this->section('content') ?>

<?php
    $statusColor = static fn (string $status): string => match ($status) {
        'New'                => 'var(--chart-1)',
        'In Progress'        => 'var(--chart-3)',
        'Awaiting Requester' => 'var(--chart-2)',
        'On Hold'            => 'var(--ink-3)',
        'Pending Approval'   => 'var(--chart-4)',
        'Resolved'           => 'var(--chart-5)',
        'Reopened'           => 'var(--vermilion)',
        'Closed'             => 'var(--chart-6)',
        default              => 'var(--ink-3)',
    };
    $priorityColor = static fn (string $priority): string => match ($priority) {
        'Low'    => 'var(--chart-5)',
        'High'   => 'var(--chart-3)',
        'Urgent' => 'var(--vermilion)',
        default  => 'var(--chart-1)',
    };
    $pct      = static fn (?float $p): string => $p === null ? 'No data' : rtrim(rtrim(number_format($p, 1), '0'), '.') . '%';
    $day      = static fn (string $ymd): string => date('j M Y', strtotime($ymd));
    $plural   = static fn (int $n, string $word): string => $n . ' ' . $word . ($n === 1 ? '' : 's');
    $rangeTxt = $day($dateFrom) . ' to ' . $day($dateTo);
    $niceMax  = static function (int $max): int {
        if ($max <= 4) {
            return 4;
        }
        $step = 10 ** (int) floor(log10($max));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($max <= $m * $step) {
                return (int) ceil($m * $step);
            }
        }

        return $max;
    };

    $lineChart = static function (array $series) use ($niceMax, $day, $plural): string {
        $w = 760; $h = 250; $l = 40; $r = 14; $t = 16; $b = 30;
        $n = count($series);
        if ($n === 0) {
            return '<div class="dash-empty">No tickets in this range.</div>';
        }
        $max   = $niceMax(max(1, ...array_values($series)));
        $plotW = $w - $l - $r;
        $plotH = $h - $t - $b;
        $x     = static fn (int $i): float => $n === 1 ? $l + $plotW / 2 : $l + $plotW * $i / ($n - 1);
        $y     = static fn (int $v): float => $t + $plotH - ($v / $max) * $plotH;
        $svg   = '<svg class="dash-line" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Tickets created per day">';
        $svg  .= '<defs><linearGradient id="dashArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" class="stop-a"/><stop offset="100%" class="stop-b"/></linearGradient></defs>';
        for ($g = 0; $g <= 4; $g++) {
            $gy   = $t + $plotH * $g / 4;
            $val  = (int) round($max * (4 - $g) / 4);
            $svg .= '<line class="grid" x1="' . $l . '" x2="' . ($w - $r) . '" y1="' . $gy . '" y2="' . $gy . '"/>';
            $svg .= '<text class="axis" x="' . ($l - 8) . '" y="' . ($gy + 4) . '" text-anchor="end">' . $val . '</text>';
        }
        $keys = array_keys($series);
        $pts  = [];
        foreach ($keys as $i => $k) {
            $pts[] = round($x($i), 1) . ',' . round($y((int) $series[$k]), 1);
        }
        $svg .= '<path class="area" d="M' . round($x(0), 1) . ',' . ($t + $plotH) . ' L' . implode(' L', $pts) . ' L' . round($x($n - 1), 1) . ',' . ($t + $plotH) . ' Z"/>';
        $svg .= '<polyline class="stroke" points="' . implode(' ', $pts) . '"/>';
        $labelEvery = max(1, (int) ceil($n / 7));
        foreach ($keys as $i => $k) {
            $cx = round($x($i), 1);
            $cy = round($y((int) $series[$k]), 1);
            $svg .= '<g class="pt"><circle class="hit" cx="' . $cx . '" cy="' . $cy . '" r="9"/>'
                . ($n <= 45 ? '<circle class="dot" cx="' . $cx . '" cy="' . $cy . '" r="3.2"/>' : '')
                . '<title>' . esc($day($k)) . ': ' . esc($plural((int) $series[$k], 'ticket')) . '</title></g>';
            if ($i % $labelEvery === 0 || $i === $n - 1) {
                $svg .= '<text class="axis" x="' . $cx . '" y="' . ($h - 8) . '" text-anchor="middle">' . esc(date('j M', strtotime($k))) . '</text>';
            }
        }

        return $svg . '</svg>';
    };

    $donut = static function (array $counts, callable $color, string $caption): string {
        $total = array_sum($counts);
        $r     = 62;
        $c     = 2 * M_PI * $r;
        $svg   = '<svg class="dash-donut" viewBox="0 0 160 160" role="img" aria-label="' . esc($caption, 'attr') . '">';
        $svg  .= '<circle class="track" cx="80" cy="80" r="' . $r . '"/>';
        $offset = 0.0;
        foreach ($counts as $label => $count) {
            if ($count <= 0 || $total === 0) {
                continue;
            }
            $len   = $c * $count / $total;
            $svg  .= '<circle class="seg" cx="80" cy="80" r="' . $r . '" style="stroke:' . $color((string) $label) . '" stroke-dasharray="' . round($len, 2) . ' ' . round($c - $len, 2) . '" stroke-dashoffset="' . round(-$offset, 2) . '"><title>' . esc($label) . ': ' . $count . '</title></circle>';
            $offset += $len;
        }
        $svg .= '<text class="big" x="80" y="80" text-anchor="middle">' . $total . '</text>';
        $svg .= '<text class="small" x="80" y="100" text-anchor="middle">' . esc($caption) . '</text>';
        $svg .= '</svg>';

        $legend = '<ul class="dash-legend">';
        foreach ($counts as $label => $count) {
            $share   = $total > 0 ? round($count / $total * 100) : 0;
            $legend .= '<li><span class="sw" style="background:' . $color((string) $label) . '"></span><span class="lg-label">' . esc($label) . '</span><span class="lg-val">' . $count . '</span><span class="lg-pct">' . $share . '%</span></li>';
        }

        return $svg . $legend . '</ul>';
    };

    $columns = static function (array $counts, callable $color) use ($niceMax): string {
        $max = $niceMax(max(1, ...array_values($counts ?: [0])));
        $out = '<div class="dash-cols">';
        foreach ($counts as $label => $count) {
            $h    = $count > 0 ? max(3, round($count / $max * 100)) : 0;
            $out .= '<div class="dash-col" title="' . esc($label, 'attr') . ': ' . $count . '">'
                . '<div class="dash-col-track"><div class="dash-col-bar" style="height:' . $h . '%;background:' . $color((string) $label) . '"><span>' . $count . '</span></div></div>'
                . '<div class="dash-col-label">' . esc($label) . '</div>'
                . '</div>';
        }

        return $out . '</div>';
    };

    $hbars = static function (array $counts, ?callable $color = null): string {
        $max = max(1, ...array_values($counts ?: [0]));
        $out = '<div class="dash-hbars">';
        $i   = 0;
        foreach ($counts as $label => $count) {
            $w    = $count > 0 ? max(2, round($count / $max * 100)) : 0;
            $fill = $color ? $color((string) $label) : 'var(--chart-' . (($i++ % 6) + 1) . ')';
            $out .= '<div class="dash-hbar"><div class="dash-hbar-label" title="' . esc($label, 'attr') . '">' . esc($label) . '</div>'
                . '<div class="dash-hbar-track"><div class="dash-hbar-fill" style="width:' . $w . '%;background:' . $fill . '"></div></div>'
                . '<div class="dash-hbar-val">' . $count . '</div></div>';
        }

        return $out . '</div>';
    };

    $ring = static function (?float $value, string $label, string $sub, string $tone = 'good', ?string $display = null): string {
        $r   = 34;
        $c   = 2 * M_PI * $r;
        $p   = $value === null ? 0 : max(0, min(100, $value));
        $len = $c * $p / 100;
        $txt = $display ?? ($value === null ? '–' : rtrim(rtrim(number_format($value, 1), '0'), '.') . '%');

        return '<div class="dash-ring tone-' . $tone . ($value === null ? ' is-empty' : ($p <= 0 ? ' is-zero' : '')) . '">'
            . '<svg viewBox="0 0 84 84" aria-hidden="true"><circle class="track" cx="42" cy="42" r="' . $r . '"/>'
            . '<circle class="arc" cx="42" cy="42" r="' . $r . '" stroke-dasharray="' . round($len, 2) . ' ' . round($c, 2) . '"/></svg>'
            . '<div class="dash-ring-val">' . esc($txt) . '</div>'
            . '<div class="dash-ring-label">' . esc($label) . '</div>'
            . '<div class="dash-ring-sub">' . esc($sub) . '</div>'
            . '</div>';
    };

    $statusShown = array_filter($statusCounts, static fn ($c, $s) => $c > 0 || in_array($s, ['New', 'In Progress', 'Resolved', 'Closed'], true), ARRAY_FILTER_USE_BOTH);
    $openShare   = $total > 0 ? round($openCount / $total * 100) : null;
    $doneShare   = $total > 0 ? round($resolvedCount / $total * 100) : null;
    $speed       = array_filter([
        'First response, median'  => $firstMedian,
        'First response, average' => $firstAverage,
        'Resolution, average'     => $resAverage,
    ], static fn ($v) => $v !== null);
    $speedMax    = $speed === [] ? 1 : max(1, ...array_values($speed));
?>

<div class="reports-page dash">
<script>(function (d) { if ('IntersectionObserver' in window && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) { d.classList.add('motion'); } })(document.currentScript.parentNode);</script>

<?php if (session()->getFlashdata('success')): ?>
    <span class="hello" role="status" data-hello data-flash><?= icon('check', 14) ?> <?= esc(session()->getFlashdata('success')) ?></span>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <span class="hello is-error" role="alert" data-flash data-stay><?= icon('flag', 14) ?> <?= esc(session()->getFlashdata('error')) ?></span>
<?php endif ?>

<div class="page-header">
    <div>
        <h1>Reports</h1>
        <div class="subtitle">Tickets created <?= esc($rangeTxt) ?><?= $department !== '' ? ' in ' . esc($department) : '' ?>. Updated <?= esc(date('j M Y g:i A')) ?>.</div>
    </div>
    <?php if ($canExport): ?>
        <details class="menu">
            <summary class="btn btn-secondary"><?= icon('download', 16) ?> Export <?= icon('chevron-down', 14) ?></summary>
            <div class="menu-pop">
                <a href="/reports/export?<?= esc($queryString) ?>">This summary <span>.csv</span></a>
                <a href="/tickets/export?format=csv">All tickets <span>.csv</span></a>
                <a href="/tickets/export?format=xls">All tickets <span>.xls</span></a>
                <a href="/tickets/export?format=json">All tickets <span>.json</span></a>
            </div>
        </details>
    <?php endif ?>
</div>

<form class="toolbar report-filters" method="get" action="/reports">
    <div class="report-range" role="radiogroup" aria-label="Date range">
        <?php foreach (['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', 'custom' => 'Custom'] as $value => $label): ?>
            <label class="report-range-opt">
                <input type="radio" name="range" value="<?= $value ?>" <?= $range === (string) $value ? 'checked' : '' ?> data-range>
                <span><?= $label ?></span>
            </label>
        <?php endforeach ?>
    </div>
    <div class="report-custom" data-custom <?= $range === 'custom' ? '' : 'hidden' ?>>
        <label class="report-field">From <input type="date" name="date_from" value="<?= esc($dateFrom) ?>"></label>
        <label class="report-field">To <input type="date" name="date_to" value="<?= esc($dateTo) ?>"></label>
    </div>
    <label class="report-field">
        Department
        <select name="department">
            <option value=""><?= ! empty($scoped) ? 'All my departments' : 'All departments' ?></option>
            <?php foreach ($deptOptions ?? departments() as $opt): ?>
                <option value="<?= esc($opt) ?>" <?= $department === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
    <?php if ($range !== '30' || $department !== ''): ?>
        <a href="/reports" class="report-reset">Reset</a>
    <?php endif ?>
</form>

<div class="dash-kpis">
    <div class="dash-kpi tone-brand">
        <div class="dash-kpi-icon"><?= icon('ticket', 20) ?></div>
        <div class="dash-kpi-body">
            <div class="dash-kpi-label">Tickets created</div>
            <div class="dash-kpi-value"><?= $total ?></div>
            <div class="dash-kpi-sub"><?= esc($rangeTxt) ?></div>
        </div>
    </div>
    <div class="dash-kpi tone-info">
        <div class="dash-kpi-icon"><?= icon('inbox', 20) ?></div>
        <div class="dash-kpi-body">
            <div class="dash-kpi-label">Still open</div>
            <div class="dash-kpi-value"><?= $openCount ?></div>
            <div class="dash-kpi-sub"><?= $openShare === null ? 'Nothing created yet' : $openShare . '% of created' ?></div>
        </div>
    </div>
    <div class="dash-kpi tone-good">
        <div class="dash-kpi-icon"><?= icon('check', 20) ?></div>
        <div class="dash-kpi-body">
            <div class="dash-kpi-label">Resolved or closed</div>
            <div class="dash-kpi-value"><?= $resolvedCount ?></div>
            <div class="dash-kpi-sub"><?= $doneShare === null ? 'Nothing created yet' : $doneShare . '% of created' ?></div>
        </div>
    </div>
    <div class="dash-kpi <?= $overdueCount > 0 ? 'tone-bad' : 'tone-calm' ?>">
        <div class="dash-kpi-icon"><?= icon('flag', 20) ?></div>
        <div class="dash-kpi-body">
            <div class="dash-kpi-label">Open and overdue</div>
            <div class="dash-kpi-value"><?= $overdueCount ?></div>
            <div class="dash-kpi-sub"><?= $unassignedOpen ?> open with no owner</div>
        </div>
    </div>
</div>

<div class="dash-row dash-row-main">
    <section class="dash-card">
        <header class="dash-card-head">
            <h3><?= icon('trend', 16) ?> Tickets created per day</h3>
            <?php if ($volumeTrimmed): ?><span class="dash-note">Showing the latest 92 days</span><?php endif ?>
        </header>
        <div class="dash-line-wrap"><?= $lineChart($volumeByDay) ?></div>
    </section>
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('pie', 16) ?> By status</h3></header>
        <div class="dash-donut-wrap"><?= $donut($statusShown, $statusColor, 'tickets') ?></div>
    </section>
</div>

<div class="dash-row dash-row-3">
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('bars', 16) ?> By priority</h3></header>
        <?= $columns($priorityCounts, $priorityColor) ?>
    </section>
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('clock', 16) ?> Open backlog by age</h3></header>
        <?= $columns($ageing, static fn (string $b): string => $b === '6+ days' ? 'var(--vermilion)' : ($b === '0 to 2 days' ? 'var(--chart-5)' : 'var(--chart-3)')) ?>
    </section>
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('inbox', 16) ?> Top categories</h3></header>
        <?php if (empty($topCategories)): ?>
            <div class="dash-empty">No tickets in this range.</div>
        <?php else: ?>
            <?= $hbars($topCategories) ?>
        <?php endif ?>
    </section>
</div>

<div class="dash-row dash-row-split">
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('gauge', 16) ?> Quality and AI self help</h3></header>
        <div class="dash-rings">
            <?= $ring($slaOn ? $slaMetPct : null, 'Resolution SLA met', $slaOn ? ($slaMet . ' met, ' . $slaPending . ' within target') : 'Starts once SLAs are on', 'good') ?>
            <?= $ring($slaOn ? $slaBreachedPct : null, 'SLA breached', $slaOn ? $plural($slaBreached, 'ticket') . ' past target' : 'Starts once SLAs are on', 'bad') ?>
            <?= $ring($reopenRate, 'Reopen rate', $plural($reopenCount, 'ticket') . ($reopenTracked ? ' reopened' : ' now reopened'), 'warn') ?>
            <?= $ring($deflectionPct, 'AI deflection', $deflectedCount . ' solved by the assistant', 'brand') ?>
            <?= $ring($aiHelpfulPct, 'Answers rated helpful', $aiVotes > 0 ? $aiHelpful . ' of ' . $plural($aiVotes, 'vote') : 'No votes yet', 'brand') ?>
            <?= $ring($csatOn && $csatAverage !== null ? $csatAverage / 5 * 100 : null, 'Satisfaction', $csatOn && $csatAverage !== null ? 'From ' . $plural($csatCount, 'rating') : ($csatOn ? 'No ratings yet' : 'Starts once feedback is on'), 'good', $csatOn && $csatAverage !== null ? number_format($csatAverage, 1) . '/5' : null) ?>
        </div>
    </section>
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('clock', 16) ?> Speed</h3></header>
        <?php if ($speed === []): ?>
            <div class="dash-empty">No answered or resolved tickets in this range yet.</div>
        <?php else: ?>
            <div class="dash-hbars dash-speed">
                <?php $i = 0; foreach ($speed as $label => $minutes): ?>
                    <div class="dash-hbar">
                        <div class="dash-hbar-label"><?= esc($label) ?></div>
                        <div class="dash-hbar-track"><div class="dash-hbar-fill" style="width:<?= max(2, round($minutes / $speedMax * 100)) ?>%;background:var(--chart-<?= ++$i ?>)"></div></div>
                        <div class="dash-hbar-val"><?= esc(format_duration($minutes)) ?></div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <div class="dash-facts">
            <div><span><?= $firstCount ?></span>answered tickets</div>
            <div><span><?= $resCount ?></span>resolved tickets</div>
            <div><span><?= $oldestOpen === null ? '0' : $oldestOpen ?></span><?= $oldestOpen === null ? 'none open' : 'days, oldest open' ?></div>
        </div>
    </section>
</div>

<?php
    $preview  = 5;
    $more     = static fn (int $count): string => $count > 5
        ? '<button type="button" class="rank-more" data-rank-more data-label="Show all ' . $count . '">Show all ' . $count . '</button>'
        : '';
    $duration = static fn (?float $m): string => $m === null ? '–' : format_duration($m);
?>

<div class="dash-row dash-row-split">
    <section class="dash-card">
        <header class="dash-card-head">
            <h3><?= icon('clock', 16) ?> Longest tickets</h3>
            <span class="dash-note">Open ones count up to now</span>
        </header>
        <?php if ($longest === []): ?>
            <div class="dash-empty">No tickets in this range.</div>
        <?php else: ?>
            <ol class="rank-list" data-rank>
                <?php foreach ($longest as $i => $r): ?>
                    <li class="<?= $i >= $preview ? 'is-extra' : '' ?>">
                        <span class="rank-no"><?= $i + 1 ?></span>
                        <a class="rank-who" href="/tickets/<?= esc(rawurlencode($r['id']), 'attr') ?>">
                            <b><?= esc($r['title']) ?></b>
                            <small><?= esc($r['owner']) ?></small>
                        </a>
                        <span class="rank-tag<?= $r['done'] ? '' : ' is-open' ?>"><?= esc($r['done'] ? $r['status'] : 'Still open') ?></span>
                        <span class="rank-val"><?= esc($duration($r['minutes'])) ?></span>
                    </li>
                <?php endforeach ?>
            </ol>
            <?= $more(count($longest)) ?>
        <?php endif ?>
    </section>
    <section class="dash-card">
        <header class="dash-card-head"><h3><?= icon('bars', 16) ?> Time to resolve</h3></header>
        <?php if (array_sum($durations) === 0): ?>
            <div class="dash-empty">No resolved tickets in this range yet.</div>
        <?php else: ?>
            <?= $columns($durations, static fn (string $b): string => match ($b) {
                'Under 1 hr', '1-4 hrs' => 'var(--chart-5)',
                '4-24 hrs'                => 'var(--chart-1)',
                '1-3 days'                  => 'var(--chart-3)',
                default                        => 'var(--vermilion)',
            }) ?>
        <?php endif ?>
    </section>
</div>

<div class="dash-row dash-row-even">
    <?php foreach ([
        ['rows' => $raisers, 'title' => 'Who raises the most tickets', 'icon' => 'inbox', 'by' => 'tickets', 'unit' => 'raised', 'empty' => 'No tickets in this range.'],
        ['rows' => $closers, 'title' => 'Who resolves the most tickets', 'icon' => 'check', 'by' => 'resolved', 'unit' => 'resolved', 'empty' => 'No resolved tickets in this range yet.'],
    ] as $card): ?>
        <section class="dash-card">
            <header class="dash-card-head">
                <h3><?= icon($card['icon'], 16) ?> <?= esc($card['title']) ?></h3>
                <?php if (count($card['rows']) > $peopleTop): ?>
                    <span class="dash-note">Top <?= $peopleTop ?>. The summary CSV lists everyone.</span>
                <?php endif ?>
            </header>
            <?php if ($card['rows'] === []): ?>
                <div class="dash-empty"><?= esc($card['empty']) ?></div>
            <?php else: ?>
                <?php $rows = array_slice($card['rows'], 0, $peopleTop); $top = max(1, $rows[0][$card['by']]); ?>
                <ol class="rank-list" data-rank>
                    <?php foreach ($rows as $i => $r): ?>
                        <li class="<?= $i >= $preview ? 'is-extra' : '' ?>">
                            <span class="rank-no"><?= $i + 1 ?></span>
                            <span class="rank-who">
                                <b><?= esc($r['name']) ?></b>
                                <small><?= esc(($r['sub'] !== '' ? $r['sub'] : 'No department')
                                    . ($card['by'] === 'tickets'
                                        ? ($r['open'] > 0 ? ', ' . $r['open'] . ' still open' : '')
                                        : ($r['slaMet'] !== null ? ', ' . $pct($r['slaMet']) . ' on time' : ''))) ?></small>
                            </span>
                            <span class="rank-bar"><span style="width:<?= max(4, round($r[$card['by']] / $top * 100)) ?>%"></span></span>
                            <span class="rank-val"><span><b><?= $r[$card['by']] ?></b> <?= $card['unit'] ?></span><small><?= $r['avgRes'] === null ? 'none resolved yet' : 'avg ' . esc(format_duration($r['avgRes'])) ?></small></span>
                        </li>
                    <?php endforeach ?>
                </ol>
                <?= $more(count($rows)) ?>
            <?php endif ?>
        </section>
    <?php endforeach ?>
</div>

<?php foreach ($breakdowns as $key => $b): ?>
    <section class="dash-card dash-table-card">
        <header class="dash-card-head">
            <h3><?= icon($key === 'agent' ? 'users' : ($key === 'company' ? 'building' : 'department'), 16) ?> <?= esc($b['title']) ?></h3>
            <?php if (! empty($b['rows']) && count($b['rows']) > $tableTop): ?>
                <span class="dash-note">Top <?= $tableTop ?> of <?= count($b['rows']) ?>. The summary CSV lists them all.</span>
            <?php endif ?>
        </header>
        <?php if (empty($b['rows'])): ?>
            <div class="dash-empty">No tickets in this range.</div>
        <?php else: ?>
            <?php $rows = array_slice($b['rows'], 0, $tableTop); $rowMax = max(1, ...array_column($rows, 'tickets')); ?>
            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Tickets</th>
                            <th scope="col" class="num">Open</th>
                            <th scope="col" class="num">Resolved</th>
                            <th scope="col" class="num">Avg first response</th>
                            <th scope="col" class="num">Avg resolution</th>
                            <th scope="col" class="num">SLA met</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <th scope="row"><?= $key === 'company' ? company_logo($r['name'], null, 18) : '' ?><?= esc($r['name']) ?></th>
                                <td class="dash-cell-bar" data-label="Tickets"><span class="dash-mini"><span style="width:<?= max(3, round($r['tickets'] / $rowMax * 100)) ?>%"></span></span><b><?= $r['tickets'] ?></b></td>
                                <td class="num" data-label="Open"><?= $r['open'] ?></td>
                                <td class="num" data-label="Resolved"><?= $r['resolved'] ?></td>
                                <td class="num" data-label="Avg first response"><?= esc($r['avgFirst'] === null ? '–' : format_duration($r['avgFirst'])) ?></td>
                                <td class="num" data-label="Avg resolution"><?= esc($r['avgRes'] === null ? '–' : format_duration($r['avgRes'])) ?></td>
                                <td class="num" data-label="SLA met"><?= $r['slaMet'] === null ? '–' : esc($pct($r['slaMet'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
<?php endforeach ?>

</div>

<script>
(function () {
    document.querySelectorAll('[data-rank-more]').forEach(function (btn) {
        var list = btn.previousElementSibling;
        btn.addEventListener('click', function () {
            var open = list.classList.toggle('is-all');
            btn.textContent = open ? 'Show fewer' : btn.getAttribute('data-label');
        });
    });
    var dash = document.querySelector('.dash.motion');
    if (dash) {
        var count = function (el) {
            var m = el.textContent.trim().match(/^(\d+(?:\.\d+)?)(%?)$/);
            if (!m || parseFloat(m[1]) === 0) { return; }
            var to = parseFloat(m[1]), dec = (m[1].split('.')[1] || '').length, suf = m[2], t0 = null;
            el.classList.add('is-counting');
            var step = function (t) {
                if (t0 === null) { t0 = t; }
                var p = Math.min(1, (t - t0) / 900), e = 1 - Math.pow(1 - p, 3);
                el.textContent = (to * e).toFixed(dec) + suf;
                if (p < 1) { requestAnimationFrame(step); } else { el.textContent = m[1] + suf; }
            };
            el.textContent = (0).toFixed(dec) + suf;
            requestAnimationFrame(step);
        };
        dash.querySelectorAll('.dash-line').forEach(function (svg) {
            var line = svg.querySelector('.stroke');
            if (line && line.getTotalLength) { svg.style.setProperty('--len', Math.ceil(line.getTotalLength())); }
            var dots = svg.querySelectorAll('.dot');
            dots.forEach(function (d, i) { d.style.setProperty('--t', dots.length > 1 ? i / (dots.length - 1) : 0); });
        });
        dash.querySelectorAll('.dash-donut').forEach(function (svg) {
            svg.querySelectorAll('.seg').forEach(function (s) {
                var c = 2 * Math.PI * parseFloat(s.getAttribute('r'));
                s.style.setProperty('--d', (-parseFloat(s.getAttribute('stroke-dashoffset') || 0) / c).toFixed(3));
            });
        });
        dash.querySelectorAll('.dash-cols, .dash-hbars, .rank-list').forEach(function (g) {
            g.querySelectorAll('.dash-col-bar, .dash-hbar-fill, .rank-bar > span').forEach(function (b, i) { b.style.setProperty('--i', i); });
        });
        var seen = new IntersectionObserver(function (items) {
            items.forEach(function (it) {
                if (!it.isIntersecting) { return; }
                it.target.classList.add('is-in');
                it.target.querySelectorAll('.dash-kpi-value, .dash-donut .big, .dash-ring-val').forEach(count);
                seen.unobserve(it.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.2 });
        dash.querySelectorAll('.dash-kpis, .dash-card').forEach(function (c) { seen.observe(c); });
    }
    var custom = document.querySelector('[data-custom]');
    document.querySelectorAll('[data-range]').forEach(function (r) {
        r.addEventListener('change', function () {
            if (custom) { custom.hidden = r.value !== 'custom' || !r.checked; }
        });
    });
})();
</script>

<?= $this->endSection() ?>
