<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in | <?= esc(brand_name()) ?></title>
    <?= theme_head() ?>
    <link rel="stylesheet" href="<?= esc(asset('css/style.css')) ?>">
    <?= brand_css() ?>
    <link rel="stylesheet" href="<?= esc(asset('css/sky.css')) ?>">
</head>
<body>
    <div class="auth-shell">
        <?= view('auth/_sky') ?>
        <?= theme_toggle('auth-theme') ?>
        <div class="auth-wrap">
            <div class="auth-card">
                <?= auth_brand() ?>
                <h1 class="sr-only">Log in</h1>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-error"><?= icon('flag', 16) ?> <?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif ?>
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success"><?= icon('check', 16) ?> <?= esc(session()->getFlashdata('success')) ?></div>
                <?php endif ?>

                <form action="/login" method="post">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required autofocus>
                    </div>
                    <div class="form-group">
                        <div class="label-row">
                            <label for="password">Password</label>
                            <a href="/forgot" class="auth-forgot">Forgot password?</a>
                        </div>
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn"><?= icon('lock', 16) ?> Log in</button>
                </form>

                <?php if (! empty($ssoAvailable)): ?>
                    <div class="auth-divider"><span>or</span></div>
                    <a href="/sso/login" class="btn btn-secondary auth-sso"><?= icon('building', 16) ?> Sign in with Microsoft</a>
                <?php endif ?>

                <div class="auth-foot">
                    <a href="/signup" class="btn btn-secondary"><?= icon('user-plus', 16) ?> Sign up</a>
                </div>
            </div>
            <div class="auth-companies" role="group" aria-label="Site colours"><?= company_logos(52, true) ?></div>

        </div>
    </div>
    <?= theme_toggle_script() ?>
</body>
</html>
