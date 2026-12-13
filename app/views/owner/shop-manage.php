<?php
$values = $values ?? array_merge($shop, ['hours' => decode_hours($shop['operating_hours'])]);
$errors = $errors ?? [];
$cover = $shop['cover_path'] ?? null;
$tabs = [
    'details'  => ['label' => 'Shop details', 'icon' => 'store'],
    'services' => ['label' => 'Services', 'icon' => 'scissors'],
    'photos'   => ['label' => 'Photos', 'icon' => 'image'],
    'reviews'  => ['label' => 'Reviews', 'icon' => 'star'],
];
?>
<div class="dashboard-page">
    <div class="page-head page-head-compact">
        <div>
            <a class="back-link" href="<?= url('/owner') ?>"><?= icon('chevron-left') ?> Back to my shops</a>
            <div class="manage-title">
                <h1><?= e($shop['name']) ?></h1>
                <?= status_badge($shop['status']) ?>
            </div>
            <p class="page-head-sub"><?= e($shop['category_name']) ?> · <?= e($shop['address']) ?></p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-outline" href="<?= url('/shop/' . (int) $shop['id']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Preview</a>
            <?php if ($shop['status'] !== 'approved'): ?>
                <form method="post" action="<?= url('/owner/shops/' . (int) $shop['id'] . '/submit') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><?= icon('arrow-right') ?> Submit for approval</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($owner['approval_status'] !== 'approved'): ?>
        <div class="notice notice-warning notice-compact">
            <?= icon('clock') ?>
            <p>Your owner account is still pending verification. You can prepare everything, but approval is required before this shop can go live.</p>
        </div>
    <?php endif; ?>

    <?php if ($shop['status'] === 'rejected'): ?>
        <div class="notice notice-error">
            <?= icon('alert') ?>
            <p><strong>This listing was rejected.</strong> <?= e($shop['rejection_reason'] ?: 'Review the details and resubmit when ready.') ?></p>
        </div>
    <?php elseif ($shop['status'] === 'pending'): ?>
        <div class="notice notice-info notice-compact">
            <?= icon('clock') ?>
            <p>This listing is in the administrator review queue. Changes you save now will be included in the review.</p>
        </div>
    <?php elseif ($shop['status'] === 'approved'): ?>
        <div class="notice notice-success notice-compact">
            <?= icon('check-circle') ?>
            <p>This shop is live. If you change core details, it will be sent back for re-verification before reappearing publicly.</p>
        </div>
    <?php endif; ?>

    <div class="shop-manage-hero">
        <div class="shop-manage-cover">
            <img src="<?= e(shop_cover($cover)) ?>" alt="<?= e($shop['name']) ?>">
        </div>
        <div class="shop-manage-summary">
            <div class="manage-summary-item"><?= icon('star') ?><div><strong><?= $shop['rating_avg'] !== null ? e(number_format((float) $shop['rating_avg'], 1)) : '—' ?></strong><span>Rating</span></div></div>
            <div class="manage-summary-item"><?= icon('scissors') ?><div><strong><?= count($services) ?></strong><span>Services</span></div></div>
            <div class="manage-summary-item"><?= icon('image') ?><div><strong><?= count($photos) ?></strong><span>Photos</span></div></div>
            <div class="manage-summary-item"><?= icon('star') ?><div><strong><?= (int) $shop['review_count'] ?></strong><span>Reviews</span></div></div>
        </div>
    </div>

    <nav class="manage-tabs" aria-label="Manage shop">
        <?php foreach ($tabs as $key => $tabInfo): ?>
            <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= url('/owner/shops/' . (int) $shop['id'] . '/edit?tab=' . $key) ?>">
                <?= icon($tabInfo['icon']) ?> <?= e($tabInfo['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'details'): ?>
        <div class="form-layout">
            <form class="shop-form" method="post" action="<?= url('/owner/shops/' . (int) $shop['id']) ?>" data-loading>
                <?= csrf_field() ?>
                <?php require BASE_PATH . '/app/views/partials/shop-form-fields.php'; ?>
                <div class="form-actions">
                    <button class="btn btn-primary btn-lg" type="submit"><?= icon('check') ?> Save details</button>
                </div>
            </form>

            <aside class="form-aside">
                <div class="aside-card">
                    <h3><?= icon('map-pin') ?> Location check</h3>
                    <p><?= e($shop['address']) ?></p>
                    <?php if (!empty($shop['landmark'])): ?><p class="small-note"><?= icon('navigation') ?> <?= e($shop['landmark']) ?></p><?php endif; ?>
                    <a class="text-link" href="<?= e('https://www.google.com/maps/?q=' . $shop['latitude'] . ',' . $shop['longitude']) ?>" target="_blank" rel="noopener">Open in Google Maps <?= icon('external') ?></a>
                </div>
                <div class="aside-card">
                    <h3><?= icon('clock') ?> Save behaviour</h3>
                    <p>Owner edits to a public shop return it to <strong>Pending</strong> so the administrator can re-verify the information before it is shown again.</p>
                </div>
                <div class="aside-card aside-card-danger">
                    <h3><?= icon('alert') ?> Delete this shop</h3>
                    <p>Deleting removes the listing, services, photos and reviews permanently.</p>
                    <form method="post" action="<?= url('/owner/shops/' . (int) $shop['id'] . '/delete') ?>" data-confirm="Delete this shop and all its services, photos and reviews? This cannot be undone.">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger-ghost btn-block" type="submit"><?= icon('trash') ?> Delete shop</button>
                    </form>
                </div>
            </aside>
        </div>
    <?php elseif ($tab === 'services'): ?>
        <?php require BASE_PATH . '/app/views/partials/shop-services-manage.php'; ?>
    <?php elseif ($tab === 'photos'): ?>
        <?php require BASE_PATH . '/app/views/partials/shop-photos-manage.php'; ?>
    <?php elseif ($tab === 'reviews'): ?>
        <?php require BASE_PATH . '/app/views/partials/shop-reviews-panel.php'; ?>
    <?php endif; ?>
</div>
