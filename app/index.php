<?php
/**
 * Web app entry. Run:  MOODLE_URL=https://your-moodle.com php -S 0.0.0.0:8080 -t app
 * Shows the login page (username + password, no token) or the app shell (rendered by assets/app.js).
 */
require __DIR__ . '/bootstrap.php';

use MoodleWS\Exception\MoodleException;

if (isset($_GET['logout']) && hash_equals(app_csrf(), (string)($_GET['csrf'] ?? ''))) {
    app_logout();
    header('Location: ./');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'login') {
    if (!hash_equals(app_csrf(), (string)($_POST['csrf'] ?? ''))) {
        $error = 'Session expired, please try again.';
    } else {
        try {
            app_login((string)($_POST['url'] ?? ''), trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
            header('Location: ./');
            exit;
        } catch (MoodleException $e) {
            $error = $e->getMessage() . ($e->hint() !== '' ? ' — ' . $e->hint() : '');
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$logged = !empty($_SESSION['token']);
$boot = [
    'page' => $logged ? 'app' : 'login',
    'csrf' => app_csrf(),
    'me' => $logged ? $_SESSION['me'] : null,
    'site' => $logged ? $_SESSION['url'] : '',
];
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title>Moodle</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%23f98012'/%3E%3Cpath d='M16 44V24l16 12 16-12v20' fill='none' stroke='%23fff' stroke-width='6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
<link rel="stylesheet" href="assets/app.css">
</head>
<body class="<?= $logged ? 'is-app' : 'is-login' ?>">
<?php if (!$logged): ?>
  <main class="login">
    <div class="orb o1"></div><div class="orb o2"></div>
    <form class="login-card" method="post" autocomplete="on">
      <div class="logo"><svg viewBox="0 0 64 64" width="44" height="44"><rect width="64" height="64" rx="16" fill="url(#lg)"/><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f98012"/><stop offset="1" stop-color="#e5484d"/></linearGradient></defs><path d="M16 44V24l16 12 16-12v20" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
      <h1 data-i="welcome">Welcome back</h1>
      <p class="muted" data-i="signin_sub">Sign in with your Moodle username and password.</p>
      <?php if ($error !== ''): ?><div class="alert"><?= $h($error) ?></div><?php endif; ?>
      <input type="hidden" name="do" value="login">
      <input type="hidden" name="csrf" value="<?= $h($boot['csrf']) ?>">
      <?php if (app_fixed_url() === ''): ?>
        <label><span data-i="site">Moodle site</span>
          <input name="url" type="text" inputmode="url" placeholder="https://moodle.example.com" value="<?= $h($_POST['url'] ?? '') ?>" required></label>
      <?php else: ?>
        <div class="site-chip"><?= $h(parse_url(app_fixed_url(), PHP_URL_HOST) ?: app_fixed_url()) ?></div>
      <?php endif; ?>
      <label><span data-i="username">Username</span>
        <input name="username" type="text" autocomplete="username" autocapitalize="none" value="<?= $h($_POST['username'] ?? '') ?>" required autofocus></label>
      <label><span data-i="password">Password</span>
        <span class="pw"><input id="pw" name="password" type="password" autocomplete="current-password" required>
        <button type="button" id="pwt" class="ghost" aria-label="Show password" data-i-title="show">&#128065;</button></span></label>
      <button class="btn primary" type="submit" data-i="signin">Sign in</button>
      <button class="btn link" type="button" id="langbtn">فارسی</button>
    </form>
  </main>
<?php else: ?>
  <div id="app"></div>
<?php endif; ?>
<script>window.APP = <?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="assets/app.js"></script>
</body>
</html>
