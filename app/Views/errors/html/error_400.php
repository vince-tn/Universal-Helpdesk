<?php
$level = ob_get_level();

try {
    echo view('errors/html/_lost', ['code' => 400, 'message' => $message ?? '']);

    return;
} catch (\Throwable $e) {
    while (ob_get_level() > $level) {
        ob_end_clean();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>That link did not work</title>
    <style>
        :root { color-scheme: light dark; --paper: #f2f5fb; --surface: #ffffff; --ink: #0f1a4a; --ink-2: #3c4872; --line: rgba(15, 26, 74, 0.14); --accent: #2457d6; --on-accent: #ffffff; }
        @media (prefers-color-scheme: dark) { :root { --paper: #080e2c; --surface: #111a48; --ink: #eaf0ff; --ink-2: #aab6e2; --line: rgba(234, 240, 255, 0.16); --accent: #5b86ff; --on-accent: #080e2c; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--paper); color: var(--ink); font: 16px/1.5 Inter, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        main { width: 100%; max-width: 440px; padding: 32px; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
        h1 { margin: 0 0 8px; font: 600 1.5rem/1.25 Poppins, Inter, system-ui, sans-serif; }
        p { margin: 0 0 24px; color: var(--ink-2); }
        a { display: inline-flex; align-items: center; height: 40px; padding: 0 18px; border-radius: 10px; background: var(--accent); color: var(--on-accent); font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1>That link did not work</h1>
        <p><?php if (ENVIRONMENT !== 'production') : ?><?= nl2br(esc($message)) ?><?php else : ?>Something in that address or form was not valid. Go back and try again.<?php endif ?></p>
        <a href="/tickets">Go to your tickets</a>
    </main>
</body>
</html>
