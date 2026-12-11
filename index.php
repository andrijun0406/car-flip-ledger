<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (currentUser()) {
    header('Location: dashboard.php');
    exit;
}
$showcaseImages = [];
foreach (['granmax', 'agya', 'sigra', 'avanza'] as $model) {
    $showcaseImages[$model] = '';
    foreach (['jpg', 'webp', 'png'] as $extension) {
        $path = "assets/images/showcase/{$model}.{$extension}";
        if (is_file(__DIR__ . '/' . $path)) {
            $showcaseImages[$model] = $path;
            break;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#101a22">
    <title data-i18n="login_page_title">Sign in · Car Flip Ledger</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script type="module" src="assets/js/login.js"></script>
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-brand">
            <div class="login-brand-lockup">
                <span class="brand-mark brand-logo"><img class="brand-logo-image" data-brand-logo src="assets/images/logo.png" alt="Car Flip Ledger"><span class="brand-mark-fallback" hidden aria-hidden="true">CF</span></span>
                <span class="eyebrow" data-i18n="landing_eyebrow">PARTNERSHIP LEDGER</span>
            </div>
            <h1 data-i18n="landing_title">Every deal,<br><em>accounted for.</em></h1>
            <p data-i18n="landing_subtitle">A clear view of your cars, capital and returns.</p>
            <div class="showcase-heading"><span class="eyebrow" data-i18n="showcase_eyebrow">IN THE SHOWROOM</span><span data-i18n="showcase_note">Popular models, ready for their next chapter.</span></div>
            <div class="showcase-grid" aria-label="Featured vehicles">
                <article class="showcase-card">
                    <img src="assets/images/showcase/granmax-fallback.svg" data-photo="<?= htmlspecialchars($showcaseImages['granmax'], ENT_QUOTES, 'UTF-8') ?>" data-fallback="assets/images/showcase/granmax-fallback.svg" alt="Daihatsu Gran Max">
                    <div><strong>Daihatsu Gran Max</strong><small data-i18n="showcase_granmax">Built for business · Andalan usaha</small></div>
                </article>
                <article class="showcase-card">
                    <img src="assets/images/showcase/agya-fallback.svg" data-photo="<?= htmlspecialchars($showcaseImages['agya'], ENT_QUOTES, 'UTF-8') ?>" data-fallback="assets/images/showcase/agya-fallback.svg" alt="Toyota Agya">
                    <div><strong>Toyota Agya</strong><small data-i18n="showcase_agya">Small car, big possibilities · Kecil, banyak peluang</small></div>
                </article>
                <article class="showcase-card">
                    <img src="assets/images/showcase/sigra-fallback.svg" data-photo="<?= htmlspecialchars($showcaseImages['sigra'], ENT_QUOTES, 'UTF-8') ?>" data-fallback="assets/images/showcase/sigra-fallback.svg" alt="Daihatsu Sigra">
                    <div><strong>Daihatsu Sigra</strong><small data-i18n="showcase_sigra">Room for every journey · Nyaman untuk keluarga</small></div>
                </article>
                <article class="showcase-card">
                    <img src="assets/images/showcase/avanza-fallback.svg" data-photo="<?= htmlspecialchars($showcaseImages['avanza'], ENT_QUOTES, 'UTF-8') ?>" data-fallback="assets/images/showcase/avanza-fallback.svg" alt="Toyota Avanza">
                    <div><strong>Toyota Avanza</strong><small data-i18n="showcase_avanza">A trusted family favorite · Andalan keluarga</small></div>
                </article>
            </div>
        </section>
        <section class="login-card">
            <div class="login-card-heading"><span class="eyebrow" data-i18n="welcome_back">WELCOME BACK</span><button class="language-toggle" type="button" data-language-toggle aria-label="Change language">EN | ID</button></div>
            <h2 data-i18n="sign_in">Sign in</h2>
            <p class="muted" data-i18n="sign_in_intro">Use your partnership account to continue.</p>
            <form id="loginForm">
                <label for="username" data-i18n="username">Username</label>
                <input id="username" name="username" autocomplete="username" required autofocus>
                <label for="password" data-i18n="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <p class="form-error" id="loginError" role="alert" hidden></p>
                <button class="button button-primary button-wide" type="submit"><span data-i18n="sign_in">Sign in</span> <span aria-hidden="true">→</span></button>
            </form>
            <p class="login-footnote" data-i18n="login_footnote">Private workspace · Andri &amp; Ovan</p>
        </section>
        <footer class="login-footer">CAR FLIP LEDGER <span>•</span> 2026</footer>
    </main>
</body>
</html>
