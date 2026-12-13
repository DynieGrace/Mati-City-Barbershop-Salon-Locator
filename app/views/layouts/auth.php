<?php
$pageTitle = $pageTitle ?? config('name');
$bodyClass = $bodyClass ?? 'page-auth';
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
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="auth-shell">
    <aside class="auth-visual">
        <div class="auth-visual-inner">
            <a class="brand brand-light" href="<?= url('/') ?>">
                <span class="brand-mark"><?= icon('scissors') ?></span>
                <span class="brand-text"><strong>Mati City</strong><small>Barbershop &amp; Salon Locator</small></span>
            </a>

            <div class="auth-visual-copy">
                <p class="eyebrow eyebrow-light">Mati City · Davao Oriental</p>
                <h1>Good hair days<br><em>start here.</em></h1>
                <p>Discover trusted barbershops and salons around the city — or put your own shop on the map.</p>
            </div>

            <div class="auth-visual-features">
                <div><?= icon('map-pin') ?><span>Every verified shop on one interactive city map</span></div>
                <div><?= icon('scissors') ?><span>Real services, prices, chairs and opening hours</span></div>
                <div><?= icon('star') ?><span>Honest reviews from Mati customers</span></div>
            </div>

            <p class="auth-visual-footer">Mati City Barbershop and Salon Locator System</p>
        </div>
        <div class="auth-visual-pattern" aria-hidden="true"></div>
    </aside>

    <main class="auth-main" id="main">
        <div class="auth-topbar">
            <a href="<?= url('/') ?>"><?= icon('chevron-left') ?> Back to website</a>
            <span>Secure sign-in</span>
        </div>

        <div class="toast-stack toast-stack-auth" data-toast-stack aria-live="polite">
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

        <div class="auth-content">
            <?= $content ?>
        </div>
    </main>
</div>

<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
