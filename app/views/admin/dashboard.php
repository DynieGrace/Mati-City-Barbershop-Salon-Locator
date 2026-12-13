<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Administration</p>
            <h1>City overview</h1>
            <p class="page-head-sub">Monitor registrations, verify listings and keep the public directory accurate.</p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-outline" href="<?= url('/admin/map') ?>"><?= icon('map-pin') ?> City map</a>
            <a class="btn btn-primary" href="<?= url('/admin/shops/new') ?>"><?= icon('plus') ?> Add shop</a>
        </div>
    </header>

    <div class="stat-grid stat-grid-6">
        <div class="stat-card">
            <span class="stat-icon"><?= icon('users') ?></span>
            <div><span class="stat-label">Customers</span><strong><?= (int) $stats['customers'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon stat-icon-green"><?= icon('shield') ?></span>
            <div><span class="stat-label">Shop owners</span><strong><?= (int) $stats['owners'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><?= icon('store') ?></span>
            <div><span class="stat-label">Shops registered</span><strong><?= (int) $stats['shops'] ?></strong><small><?= (int) $stats['shops_approved'] ?> live</small></div>
        </div>
        <div class="stat-card stat-card-attention">
            <span class="stat-icon stat-icon-amber"><?= icon('clock') ?></span>
            <div><span class="stat-label">Pending shops</span><strong><?= (int) $stats['shops_pending'] ?></strong></div>
        </div>
        <div class="stat-card stat-card-attention">
            <span class="stat-icon stat-icon-amber"><?= icon('user') ?></span>
            <div><span class="stat-label">Pending owners</span><strong><?= (int) $stats['owners_pending'] ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon stat-icon-rose"><?= icon('star') ?></span>
            <div><span class="stat-label">Average rating</span><strong><?= e(number_format((float) $stats['rating'], 1)) ?><small> / 5</small></strong><small><?= (int) $stats['reviews'] ?> reviews</small></div>
        </div>
    </div>

    <div class="dashboard-two-col dashboard-two-col-wide">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Owner requests</h2>
                    <p>New business owners waiting for account verification.</p>
                </div>
                <a class="text-link" href="<?= url('/admin/owners?status=pending') ?>">View all <?= icon('arrow-right') ?></a>
            </div>
            <?php if ($pendingOwners === []): ?>
                <div class="empty-state empty-state-sm">
                    <span class="empty-icon"><?= icon('check-circle') ?></span>
                    <h3>No pending owner requests</h3>
                    <p>All owner accounts are up to date.</p>
                </div>
            <?php else: ?>
                <div class="queue-list">
                    <?php foreach ($pendingOwners as $pendingOwner): ?>
                        <div class="queue-item">
                            <span class="avatar"><?= e(initials($pendingOwner['owner_name'])) ?></span>
                            <div class="queue-item-body">
                                <strong><?= e($pendingOwner['owner_name']) ?></strong>
                                <span><?= e($pendingOwner['email']) ?> · <?= e($pendingOwner['contact_number']) ?></span>
                                <span class="queue-meta"><?= icon('store') ?> <?= (int) $pendingOwner['shop_count'] ?> shop<?= (int) $pendingOwner['shop_count'] === 1 ? '' : 's' ?> prepared · applied <?= e(time_ago($pendingOwner['created_at'])) ?></span>
                            </div>
                            <div class="queue-actions">
                                <a class="btn btn-ghost btn-xs" href="<?= url('/admin/owners?q=' . urlencode($pendingOwner['email'])) ?>">Review</a>
                                <form method="post" action="<?= url('/admin/owners/' . (int) $pendingOwner['id'] . '/approve') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return" value="/admin">
                                    <button class="btn btn-primary btn-xs" type="submit"><?= icon('check') ?> Approve</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Shop approvals</h2>
                    <p>Listings submitted for verification.</p>
                </div>
                <a class="text-link" href="<?= url('/admin/shops?status=pending') ?>">View all <?= icon('arrow-right') ?></a>
            </div>
            <?php if ($pendingShops === []): ?>
                <div class="empty-state empty-state-sm">
                    <span class="empty-icon"><?= icon('check-circle') ?></span>
                    <h3>No shops waiting</h3>
                    <p>Every submitted listing has been reviewed.</p>
                </div>
            <?php else: ?>
                <div class="queue-list">
                    <?php foreach ($pendingShops as $pendingShop): ?>
                        <div class="queue-item">
                            <img class="queue-thumb" src="<?= e(shop_cover($pendingShop['cover_path'] ?? null)) ?>" alt="" loading="lazy">
                            <div class="queue-item-body">
                                <strong><?= e($pendingShop['name']) ?></strong>
                                <span><?= e($pendingShop['category_name']) ?> · <?= e($pendingShop['barangay']) ?></span>
                                <span class="queue-meta"><?= icon('user') ?> <?= e($pendingShop['owner_name']) ?> · <?= e(time_ago($pendingShop['created_at'])) ?>
                                    <?php if ($pendingShop['owner_approval'] !== 'approved'): ?><span class="badge badge-pending">Owner pending</span><?php endif; ?>
                                </span>
                            </div>
                            <div class="queue-actions">
                                <a class="btn btn-ghost btn-xs" href="<?= url('/admin/shops/' . (int) $pendingShop['id'] . '/edit') ?>">Review</a>
                                <?php if ($pendingShop['owner_approval'] === 'approved'): ?>
                                    <form method="post" action="<?= url('/admin/shops/' . (int) $pendingShop['id'] . '/approve') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return" value="/admin">
                                        <button class="btn btn-primary btn-xs" type="submit"><?= icon('check') ?> Approve</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="dashboard-two-col dashboard-two-col-wide">
        <section class="panel">
            <div class="panel-head">
                <div><h2>Shops by category</h2><p>Approved public listings.</p></div>
                <a class="text-link" href="<?= url('/admin/categories') ?>">Manage</a>
            </div>
            <div class="category-bars">
                <?php $maxCategory = max(1, ...array_map(static fn (array $c): int => (int) $c['total'], $categoryStats ?: [['total' => 0]])); ?>
                <?php foreach ($categoryStats as $cat): ?>
                    <div class="category-bar-row">
                        <span class="category-bar-label"><?= icon($cat['icon']) ?> <?= e($cat['name']) ?></span>
                        <div class="category-bar"><span style="width:<?= e(number_format((int) $cat['total'] / $maxCategory * 100, 1, '.', '')) ?>%"></span></div>
                        <strong><?= (int) $cat['total'] ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div><h2>Newest accounts</h2><p>Latest registrations across all roles.</p></div>
                <a class="text-link" href="<?= url('/admin/users') ?>">All users</a>
            </div>
            <div class="mini-user-list">
                <?php foreach ($recentUsers as $recentUser): ?>
                    <div class="mini-user">
                        <span class="avatar avatar-sm"><?= e(initials($recentUser['name'])) ?></span>
                        <div>
                            <strong><?= e($recentUser['name']) ?></strong>
                            <span><?= e($recentUser['email']) ?></span>
                        </div>
                        <div class="mini-user-meta">
                            <span class="badge badge-role-<?= e($recentUser['role']) ?>"><?= e(ucfirst($recentUser['role'])) ?></span>
                            <span><?= e(time_ago($recentUser['created_at'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <div><h2>Latest reviews</h2><p>Monitor customer feedback across all listings.</p></div>
            <a class="text-link" href="<?= url('/admin/reviews') ?>">Moderate reviews <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($recentReviews === []): ?>
            <div class="empty-state empty-state-sm"><span class="empty-icon"><?= icon('star') ?></span><h3>No reviews yet</h3><p>Customer reviews will appear here.</p></div>
        <?php else: ?>
            <div class="mini-review-list">
                <?php foreach ($recentReviews as $review): ?>
                    <article class="mini-review">
                        <div class="avatar avatar-sm"><?= e(initials($review['user_name'])) ?></div>
                        <div>
                            <div class="mini-review-head">
                                <strong><?= e($review['user_name']) ?></strong>
                                <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                                <?= status_badge($review['status']) ?>
                            </div>
                            <p><?= e(truncate((string) $review['body'], 150)) ?></p>
                            <span class="mini-review-meta"><a href="<?= url('/shop/' . (int) $review['shop_id']) ?>" target="_blank" rel="noopener"><?= e($review['shop_name']) ?></a> · <?= e(time_ago($review['created_at'])) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
