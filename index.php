<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#101a22">
    <title>Sign in · Car Flip Ledger</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script type="module" src="assets/js/login.js"></script>
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-brand">
            <div class="brand-mark" aria-hidden="true">CF</div>
            <span class="eyebrow">PARTNERSHIP LEDGER</span>
            <h1>Every deal,<br><em>accounted for.</em></h1>
            <p>A clear view of your cars, capital and returns.</p>
        </section>
        <section class="login-card">
            <span class="eyebrow">WELCOME BACK</span>
            <h2>Sign in</h2>
            <p class="muted">Use your partnership account to continue.</p>
            <form id="loginForm">
                <label for="username">Username</label>
                <input id="username" name="username" autocomplete="username" required autofocus>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <p class="form-error" id="loginError" role="alert" hidden></p>
                <button class="button button-primary button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>
            <p class="login-footnote">Private workspace · Andri &amp; Ovan</p>
        </section>
        <footer class="login-footer">CAR FLIP LEDGER <span>•</span> 2026</footer>
    </main>
</body>
</html>
