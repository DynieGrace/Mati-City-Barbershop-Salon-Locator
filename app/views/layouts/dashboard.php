<?php
$user = current_user();
$role = $user['role'] ?? 'customer';
$activeNav = $activeNav ?? '';
$pageTitle = $pageTitle ?? ('Dashboard — ' . config('name'));
$bodyClass = $bodyClass ?? 'page-dashboard';
$flashes = flashes();
$pending = $role === 'admin' ? admin_pending_counts() : null;
$owner = $role === 'owner' ? owner_profile() : null;
$dashboardLabel = $role === 'admin' ? 'Admin console' : 'Owner workspace';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#132a24">
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#dashboard-main">Skip to content</a>

<div class="dashboard-shell">
    <aside class="sidebar" data-sidebar>
        <div class="sidebar-head">
            <a class="brand brand-light" href="<?= url('/') ?>">
                <span class="brand-mark"><?= icon('scissors') ?></span>
                <span class="brand-text"><strong>Mati City</strong><small>Barbershop &amp; Salon Locator</small></span>
            </a>
            <button type="button" class="sidebar-close" data-sidebar-close aria-label="Close navigation"><?= icon('close') ?></button>
        </div>

        <div class="sidebar-account">
            <span class="avatar"><?= e(initials($user['name'] ?? '?')) ?></span>
            <div>
                <strong><?= e($user['name'] ?? '') ?></strong>
                <span><?= e(ucfirst($role)) ?><?php if ($owner): ?> · <?= e(status_label($owner['approval_status'])) ?><?php endif; ?></span>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Dashboard navigation">
            <?php if ($role === 'owner'): ?>
                <p class="sidebar-label">Workspace</p>
                <a class="<?= $activeNav === 'overview' ? 'is-active' : '' ?>" href="<?= url('/owner') ?>"><?= icon('dashboard') ?><span>Overview</span></a>
                <a class="<?= $activeNav === 'shops' ? 'is-active' : '' ?>" href="<?= url('/owner') ?>#my-shops"><?= icon('store') ?><span>My shops</span></a>
                <a class="<?= $activeNav === 'add-shop' ? 'is-active' : '' ?>" href="<?= url('/owner/shops/new') ?>"><?= icon('plus') ?><span>Add a shop</span></a>
                <a class="<?= $activeNav === 'reviews' ? 'is-active' : '' ?>" href="<?= url('/owner/reviews') ?>"><?= icon('star') ?><span>Reviews</span></a>
                <p class="sidebar-label">Account</p>
                <a class="<?= $activeNav === 'profile' ? 'is-active' : '' ?>" href="<?= url('/owner/profile') ?>"><?= icon('settings') ?><span>Settings</span></a>
            <?php else: ?>
                <p class="sidebar-label">Administration</p>
                <a class="<?= $activeNav === 'overview' ? 'is-active' : '' ?>" href="<?= url('/admin') ?>"><?= icon('dashboard') ?><span>Overview</span></a>
                <a class="<?= $activeNav === 'owners' ? 'is-active' : '' ?>" href="<?= url('/admin/owners') ?>"><?= icon('users') ?><span>Owner requests</span><?php if ($pending['owners'] > 0): ?><span class="nav-badge"><?= $pending['owners'] ?></span><?php endif; ?></a>
                <a class="<?= $activeNav === 'shops' ? 'is-active' : '' ?>" href="<?= url('/admin/shops') ?>"><?= icon('store') ?><span>Shops</span><?php if ($pending['shops'] > 0): ?><span class="nav-badge"><?= $pending['shops'] ?></span><?php endif; ?></a>
                <a class="<?= $activeNav === 'categories' ? 'is-active' : '' ?>" href="<?= url('/admin/categories') ?>"><?= icon('tag') ?><span>Categories</span></a>
                <a class="<?= $activeNav === 'users' ? 'is-active' : '' ?>" href="<?= url('/admin/users') ?>"><?= icon('user') ?><span>User accounts</span></a>
                <a class="<?= $activeNav === 'reviews' ? 'is-active' : '' ?>" href="<?= url('/admin/reviews') ?>"><?= icon('star') ?><span>Reviews</span></a>
                <p class="sidebar-label">City</p>
                <a class="<?= $activeNav === 'map' ? 'is-active' : '' ?>" href="<?= url('/admin/map') ?>"><?= icon('map-pin') ?><span>City map</span></a>
                <p class="sidebar-label">Integrations</p>
                <a class="<?= $activeNav === 'api-keys' ? 'is-active' : '' ?>" href="<?= url('/admin/api-keys') ?>"><?= icon('shield') ?><span>API keys</span></a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= url('/') ?>" class="sidebar-site-link"><?= icon('external') ?><span>View public site</span></a>
            <form method="post" action="<?= url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= icon('logout') ?><span>Sign out</span></button>
            </form>
        </div>
    </aside>

    <div class="sidebar-overlay" data-sidebar-overlay></div>

    <div class="dashboard-body">
        <header class="dashboard-topbar">
            <button type="button" class="topbar-toggle" data-sidebar-toggle aria-label="Open navigation"><?= icon('menu') ?></button>
            <div class="topbar-title">
                <span class="topbar-eyebrow"><?= e($dashboardLabel) ?></span>
                <strong><?= e(match ($activeNav) {
                    'overview' => 'Overview',
                    'shops'    => 'Shop listings',
                    'add-shop' => 'Add a shop',
                    'owners'   => 'Owner requests',
                    'categories' => 'Shop categories',
                    'users'    => 'User accounts',
                    'reviews'  => 'Reviews & ratings',
                    'map'      => 'City map',
                    'api-keys' => 'API keys',
                    'profile'  => 'Account settings',
                    default    => 'Dashboard',
                }) ?></strong>
            </div>
            <div class="topbar-actions">
                <a class="topbar-link" href="<?= url('/') ?>" target="_blank" rel="noopener"><?= icon('external') ?> <span>View site</span></a>
                <details class="user-menu user-menu-dark">
                    <summary>
                        <span class="avatar avatar-sm"><?= e(initials($user['name'] ?? '?')) ?></span>
                        <?= icon('chevron-down') ?>
                    </summary>
                    <div class="user-menu-panel">
                        <div class="user-menu-head">
                            <strong><?= e($user['name'] ?? '') ?></strong>
                            <span><?= e($user['email'] ?? '') ?></span>
                        </div>
                        <?php if ($role === 'owner'): ?>
                            <a href="<?= url('/owner/profile') ?>"><?= icon('settings') ?> Account settings</a>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/logout') ?>">
                            <?= csrf_field() ?>
                            <button type="submit"><?= icon('logout') ?> Sign out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <div class="dashboard-main" id="dashboard-main">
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

            <?= $content ?>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
window.MATI_CENTER = <?= json_encode(config('center'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.MATI_BASE = <?= json_encode(url(''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
