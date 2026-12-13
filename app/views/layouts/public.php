<?php
$user = current_user();
$path = current_path();
$appName = config('name');
$pageTitle = $pageTitle ?? ($appName . ' — ' . config('tagline'));
$bodyClass = $bodyClass ?? '';
$flashes = flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e(config('description')) ?>">
    <meta name="theme-color" content="#132a24">
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,500&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="<?= url('/') ?>" aria-label="<?= e($appName) ?> home">
            <span class="brand-mark"><?= icon('scissors') ?></span>
            <span class="brand-text">
                <strong>Mati City</strong>
                <small>Barbershop &amp; Salon Locator</small>
            </span>
        </a>

        <button class="nav-toggle" type="button" data-nav-toggle aria-label="Open menu" aria-expanded="false" aria-controls="primary-nav">
            <?= icon('menu', 'icon-menu') ?>
            <?= icon('close', 'icon-close') ?>
        </button>

        <nav class="primary-nav" id="primary-nav" data-nav>
            <a class="<?= $path === '/' ? 'is-active' : '' ?>" href="<?= url('/') ?>">Home</a>
            <a class="<?= str_starts_with($path, '/shops') || str_starts_with($path, '/shop/') ? 'is-active' : '' ?>" href="<?= url('/shops') ?>">Directory</a>
            <a class="<?= $path === '/map' ? 'is-active' : '' ?>" href="<?= url('/map') ?>">City Map</a>
            <a class="<?= $path === '/about' ? 'is-active' : '' ?>" href="<?= url('/about') ?>">About</a>
            <a class="nav-owner-link" href="<?= $user && $user['role'] === 'owner' ? url('/owner') : ($user && $user['role'] === 'admin' ? url('/admin') : url('/list-your-shop')) ?>">
                <span><?= icon('store') ?> For shop owners</span>
            </a>

            <div class="nav-auth-mobile">
                <?php if ($user): ?>
                    <a class="btn btn-ghost btn-block" href="<?= e(dashboard_url($user)) ?>"><?= icon('dashboard') ?> My dashboard</a>
                    <form method="post" action="<?= url('/logout') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline btn-block" type="submit"><?= icon('logout') ?> Sign out</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline btn-block" href="<?= url('/login') ?>">Sign in</a>
                    <a class="btn btn-primary btn-block" href="<?= url('/register') ?>">Create account</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="header-actions">
            <?php if ($user): ?>
                <details class="user-menu">
                    <summary>
                        <span class="avatar avatar-sm"><?= e(initials($user['name'])) ?></span>
                        <span class="user-menu-name"><?= e(explode(' ', $user['name'])[0]) ?></span>
                        <?= icon('chevron-down') ?>
                    </summary>
                    <div class="user-menu-panel">
                        <div class="user-menu-head">
                            <strong><?= e($user['name']) ?></strong>
                            <span><?= e(ucfirst($user['role'])) ?> account</span>
                        </div>
                        <a href="<?= e(dashboard_url($user)) ?>"><?= icon('dashboard') ?> My dashboard</a>
                        <?php if ($user['role'] === 'owner'): ?>
                            <a href="<?= url('/owner/shops/new') ?>"><?= icon('plus') ?> Add a shop</a>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/logout') ?>">
                            <?= csrf_field() ?>
                            <button type="submit"><?= icon('logout') ?> Sign out</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a class="header-login" href="<?= url('/login') ?>">Sign in</a>
                <a class="btn btn-primary btn-sm" href="<?= url('/register') ?>">Create account</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="toast-stack" data-toast-stack aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <div class="toast toast-<?= e($flash['type']) ?>" role="status" data-toast>
            <span class="toast-icon">
                <?= icon(match ($flash['type']) {
                    'success' => 'check-circle',
                    'error'   => 'x-circle',
                    'warning' => 'alert',
                    default   => 'info',
                }) ?>
            </span>
            <p><?= e($flash['message']) ?></p>
            <button type="button" class="toast-close" data-toast-close aria-label="Dismiss notification"><?= icon('close') ?></button>
        </div>
    <?php endforeach; ?>
</div>

<main id="main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= url('/') ?>">
                <span class="brand-mark"><?= icon('scissors') ?></span>
                <span class="brand-text"><strong>Mati City</strong><small>Barbershop &amp; Salon Locator</small></span>
            </a>
            <p>A local directory helping residents and visitors discover trusted barbershops and salons across Mati City, Davao Oriental.</p>
            <p class="footer-location"><?= icon('map-pin') ?> Mati City, Davao Oriental, Philippines</p>
        </div>

        <div class="footer-col">
            <h3>Explore</h3>
            <a href="<?= url('/shops') ?>">Shop directory</a>
            <a href="<?= url('/map') ?>">Interactive city map</a>
            <a href="<?= url('/shops?kind=barbershop') ?>">Barbershops</a>
            <a href="<?= url('/shops?kind=salon') ?>">Salons &amp; spas</a>
        </div>

        <div class="footer-col">
            <h3>For businesses</h3>
            <a href="<?= url('/list-your-shop') ?>">List your shop</a>
            <a href="<?= url('/login') ?>">Owner sign in</a>
            <a href="<?= url('/about') ?>">How it works</a>
        </div>

        <div class="footer-col">
            <h3>About the data</h3>
            <p class="footer-note">Shop details, prices and hours are maintained by verified owners and reviewed by city administrators.</p>
            <p class="footer-note">Map data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors.</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> Mati City Barbershop &amp; Salon Locator</p>
        <p>Built for the Mati City community.</p>
    </div>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
window.MATI_CENTER = <?= json_encode(config('center'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.MATI_BASE = <?= json_encode(url(''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
