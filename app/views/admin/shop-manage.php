<?php
$values = $values ?? array_merge($shop, [
    'hours' => decode_hours($shop['operating_hours']),
    'rejection_reason' => $shop['rejection_reason'] ?? '',
]);
$errors = $errors ?? [];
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
            <a class="back-link" href="<?= url('/admin/shops') ?>"><?= icon('chevron-left') ?> Back to shops</a>
            <div class="manage-title">
                <h1><?= e($shop['name']) ?></h1>
                <?= status_badge($shop['status']) ?>
                <?php if ($shop['owner_approval'] !== 'approved'): ?><span class="badge badge-pending">Owner <?= e($shop['owner_approval']) ?></span><?php endif; ?>
            </div>
            <p class="page-head-sub"><?= e($shop['owner_name']) ?> · <?= e($shop['category_name']) ?> · <?= e($shop['address']) ?></p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-outline" href="<?= url('/shop/' . (int) $shop['id']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Preview</a>
            <?php if ($shop['status'] === 'pending'): ?>
                <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/approve') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return" value="/admin/shops/<?= (int) $shop['id'] ?>/edit">
                    <button class="btn btn-primary" type="submit" <?= $shop['owner_approval'] !== 'approved' ? 'disabled title="Approve the owner first"' : '' ?>><?= icon('check') ?> Approve shop</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($shop['owner_approval'] !== 'approved'): ?>
        <div class="notice notice-warning">
            <?= icon('alert') ?>
            <p><strong>Owner not yet approved.</strong> This shop cannot appear publicly until the owner application is approved. <a href="<?= url('/admin/owners?q=' . urlencode($shop['owner_email'] ?? '')) ?>">Review the owner</a>.</p>
        </div>
    <?php endif; ?>

    <div class="shop-manage-hero">
        <div class="shop-manage-cover"><img src="<?= e(shop_cover($shop['cover_path'] ?? null)) ?>" alt="<?= e($shop['name']) ?>"></div>
        <div class="shop-manage-summary">
            <div class="manage-summary-item"><?= icon('star') ?><div><strong><?= $shop['rating_avg'] !== null ? e(number_format((float) $shop['rating_avg'], 1)) : '—' ?></strong><span>Rating</span></div></div>
            <div class="manage-summary-item"><?= icon('scissors') ?><div><strong><?= count($services) ?></strong><span>Services</span></div></div>
            <div class="manage-summary-item"><?= icon('image') ?><div><strong><?= count($photos) ?></strong><span>Photos</span></div></div>
            <div class="manage-summary-item"><?= icon('star') ?><div><strong><?= (int) $shop['review_count'] ?></strong><span>Reviews</span></div></div>
        </div>
    </div>

    <nav class="manage-tabs" aria-label="Manage shop">
        <?php foreach ($tabs as $key => $tabInfo): ?>
            <a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= url('/admin/shops/' . (int) $shop['id'] . '/edit?tab=' . $key) ?>"><?= icon($tabInfo['icon']) ?> <?= e($tabInfo['label']) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'details'): ?>
        <div class="form-layout">
            <form class="shop-form" method="post" action="<?= url('/admin/shops/' . (int) $shop['id']) ?>" data-loading>
                <?= csrf_field() ?>
                <?php $admin = true; require BASE_PATH . '/app/views/partials/shop-form-fields.php'; ?>
                <div class="form-actions">
                    <button class="btn btn-primary btn-lg" type="submit"><?= icon('check') ?> Save changes</button>
                </div>
            </form>

            <aside class="form-aside">
                <div class="aside-card">
                    <h3><?= icon('info') ?> Record</h3>
                    <dl class="detail-list detail-list-compact">
                        <div><dt>Shop ID</dt><dd>#<?= (int) $shop['id'] ?></dd></div>
                        <div><dt>Created</dt><dd><?= e(format_date($shop['created_at'])) ?></dd></div>
                        <div><dt>Last updated</dt><dd><?= e(format_date($shop['updated_at'])) ?></dd></div>
                        <div><dt>Approved</dt><dd><?= $shop['approved_at'] ? e(format_date($shop['approved_at'])) : '—' ?></dd></div>
                    </dl>
                </div>
                <div class="aside-card aside-card-danger">
                    <h3><?= icon('alert') ?> Delete record</h3>
                    <p>Removes the shop, location, services, photos and customer reviews.</p>
                    <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/delete') ?>" data-confirm="Permanently delete this shop and every related record?">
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
