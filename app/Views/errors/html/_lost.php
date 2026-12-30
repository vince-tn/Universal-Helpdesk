<?php
    $code     = (int) ($code ?? 404);
    $signedIn = (bool) session()->get('isLoggedIn');
    $path     = '/' . ltrim(uri_string(), '/');
    $path     = mb_strlen($path) > 48 ? mb_substr($path, 0, 45) . '...' : $path;
    $heading  = $code === 404 ? 'We could not find that page' : 'That link did not work';
    $left     = 'M34 25H160L152 37.5L166 50L154 62.5L168 75L153 87.5L165 100L152 112.5L160 125H34A14 14 0 0 1 20 111V87A12 12 0 0 0 20 63V39A14 14 0 0 1 34 25Z';
    $right    = 'M160 25H286A14 14 0 0 1 300 39V63A12 12 0 0 0 300 87V111A14 14 0 0 1 286 125H160L152 112.5L165 100L153 87.5L168 75L154 62.5L166 50L152 37.5Z';
    $tear     = 'M160 25L152 37.5L166 50L154 62.5L168 75L153 87.5L165 100L152 112.5L160 125';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= $code === 404 ? 'Page not found' : 'That link did not work' ?> | <?= esc(brand_name()) ?></title>
    <?= theme_head() ?>
    <link rel="stylesheet" href="<?= esc(asset('css/style.css')) ?>">
    <?= brand_css() ?>
    <link rel="stylesheet" href="<?= esc(asset('css/sky.css')) ?>">
</head>
<body>
    <div class="auth-shell">
        <?= view('auth/_sky') ?>
        <?= theme_toggle('auth-theme') ?>
        <main class="auth-wrap">
            <div class="auth-card lost-card">
                <?= auth_brand() ?>
                <svg class="lost-art" viewBox="0 0 320 150" role="img" aria-label="A ticket torn in half">
                    <defs>
                        <linearGradient id="lost-fill" x1="0" y1="0" x2="0.35" y2="1">
                            <stop offset="0" class="lost-stop-a"/>
                            <stop offset="1" class="lost-stop-b"/>
                        </linearGradient>
                        <clipPath id="lost-l"><path d="<?= $left ?>"/></clipPath>
                        <clipPath id="lost-r"><path d="<?= $right ?>"/></clipPath>
                    </defs>
                    <g class="lost-half lost-l">
                        <g clip-path="url(#lost-l)">
                            <rect width="320" height="150" fill="url(#lost-fill)"/>
                            <path d="M68 38V112" class="lost-perf"/>
                            <text x="160" y="77" class="lost-num" text-anchor="middle" dominant-baseline="central"><?= $code ?></text>
                        </g>
                        <path d="<?= $tear ?>" class="lost-edge"/>
                    </g>
                    <g class="lost-half lost-r">
                        <g clip-path="url(#lost-r)">
                            <rect width="320" height="150" fill="url(#lost-fill)"/>
                            <path d="M252 38V112" class="lost-perf"/>
                            <text x="160" y="77" class="lost-num" text-anchor="middle" dominant-baseline="central"><?= $code ?></text>
                        </g>
                        <path d="<?= $tear ?>" class="lost-edge"/>
                    </g>
                </svg>

                <h1><?= $heading ?></h1>
                <?php if ($code === 404): ?>
                    <p class="subtitle">There is nothing at <b><?= esc($path) ?></b>. The link may be old or mistyped, or your account cannot open it.</p>
                <?php else: ?>
                    <p class="subtitle">Something in that address or form was not valid. Go back and try again.</p>
                <?php endif ?>
                <?php if (ENVIRONMENT !== 'production' && trim((string) ($message ?? '')) !== ''): ?>
                    <p class="lost-debug"><?= esc((string) $message) ?></p>
                <?php endif ?>

                <div class="lost-actions">
                    <?php if ($signedIn): ?>
                        <a href="/tickets" class="btn"><?= icon('ticket', 16) ?> Go to your tickets</a>
                    <?php else: ?>
                        <a href="/login" class="btn"><?= icon('lock', 16) ?> Log in</a>
                    <?php endif ?>
                    <button type="button" class="btn btn-secondary" data-back hidden><?= icon('chevron-left', 16) ?> Go back</button>
                </div>

                <div class="auth-foot lost-foot">
                    <?php if ($signedIn): ?>
                        <span>Think this link should work? <a href="/tickets/new">Raise a ticket</a></span>
                    <?php else: ?>
                        <span>New here? <a href="/signup">Create an account</a></span>
                    <?php endif ?>
                </div>
            </div>
        </main>
    </div>
    <script>
    (function () {
        var back = document.querySelector('[data-back]');
        if (back && window.history.length > 1) {
            back.hidden = false;
            back.addEventListener('click', function () { window.history.back(); });
        }
    })();
    </script>
    <?= theme_toggle_script() ?>
</body>
</html>
