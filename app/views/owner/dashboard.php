<?php
$user = current_user();
?>
<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Owner workspace</p>
            <h1>Welcome back, <?= e(explode(' ', $user['name'])[0]) ?>.</h1>
            <p class="page-head-sub">Keep your shop details fresh, respond to what customers are saying, and check your live listing.</p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-primary" href="<?= url('/owner/shops/new') ?>"><?= icon('plus') ?> Add a shop</a>
        </div>
    </header>

    <?php if ($owner['approval_status'] === 'pending'): ?>
        <div class="notice notice-warning">
            <?= icon('clock') ?>
            <div>
                <p><strong>Your owner account is awaiting verification.</strong> You can prepare your shop, services and photos now. Your listing will stay private until both your account and the shop are approved by an administrator.</p>
            </div>
        </div>
    <?php elseif ($owner['approval_status'] === 'rejected'): ?>
        <div class="notice notice-error">
            <?= icon('x-circle') ?>
            <div>
                <p><strong>Your owner application was not approved.</strong> <?= e($owner['admin_notes'] ?: 'Please contact the administrator for more information.') ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="notice notice-success notice-compact">
            <?= icon('check-circle') ?>
            <p><strong>Verified owner.</strong> Your account is approved. Each shop still goes through listing review before it becomes public.</p>
        </div>
    <?php endif; ?>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><?= icon('store') ?></span>
            <div><span class="stat-label">Total shops</span><strong><?= count($shops) ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon stat-icon-green"><?= icon('check-circle') ?></span>
            <div><span class="stat-label">Live listings</span><strong><?= (int) $approvedCount ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon stat-icon-amber"><?= icon('clock') ?></span>
            <div><span class="stat-label">Awaiting review</span><strong><?= (int) $pendingCount ?></strong></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon stat-icon-rose"><?= icon('star') ?></span>
            <div><span class="stat-label">Average rating</span><strong><?= (int) $rating['review_count'] > 0 ? e(number_format((float) $rating['avg_rating'], 1)) : '—' ?><small><?= (int) $rating['review_count'] > 0 ? ' / 5' : '' ?></small></strong></div>
        </div>
    </div>

    <section class="panel" id="my-shops">
        <div class="panel-head">
            <div>
                <h2>My shops</h2>
                <p>Manage your listing details, service menu, photos and location.</p>
            </div>
            <a class="text-link" href="<?= url('/owner/shops/new') ?>"><?= icon('plus') ?> Add shop</a>
        </div>

        <?php if ($shops === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('store') ?></span>
                <h3>You haven't added a shop yet</h3>
                <p>Register your barbershop or salon, add your service menu and pin your exact location. You can save it as a draft and submit when ready.</p>
                <a class="btn btn-primary" href="<?= url('/owner/shops/new') ?>"><?= icon('plus') ?> Create your first listing</a>
            </div>
        <?php else: ?>
            <div class="owner-shop-list">
                <?php foreach ($shops as $shop): ?>
                    <?php $openState = shop_open_state($shop['operating_hours']); ?>
                    <article class="owner-shop-card">
                        <div class="owner-shop-media">
                            <img src="<?= e(shop_cover($shop['cover_path'] ?? null)) ?>" alt="<?= e($shop['name']) ?>" loading="lazy">
                        </div>
                        <div class="owner-shop-body">
                            <div class="owner-shop-top">
                                <?= status_badge($shop['status']) ?>
                                <span class="badge badge-kind kind-<?= e($shop['category_kind']) ?>"><?= e($shop['category_name']) ?></span>
                                <?php if (!empty($shop['is_featured'])): ?><span class="badge badge-featured"><?= icon('star') ?> Featured</span><?php endif; ?>
                            </div>
                            <h3><?= e($shop['name']) ?></h3>
                            <p class="owner-shop-address"><?= icon('map-pin') ?> <?= e($shop['address']) ?></p>
                            <div class="owner-shop-meta">
                                <span><?= rating_text($shop['rating_avg'] !== null ? (float) $shop['rating_avg'] : null, (int) $shop['review_count']) ?></span>
                                <span><?= icon('scissors') ?> <?= (int) $shop['service_count'] ?> service<?= (int) $shop['service_count'] === 1 ? '' : 's' ?></span>
                                <span class="open-pill <?= $openState['open'] ? 'is-open' : 'is-closed' ?>"><span class="dot"></span><?= e($openState['label']) ?></span>
                            </div>

                            <?php if ($shop['status'] === 'rejected' && !empty($shop['rejection_reason'])): ?>
                                <div class="inline-alert"><?= icon('alert') ?> <span><strong>Needs changes:</strong> <?= e($shop['rejection_reason']) ?></span></div>
                            <?php elseif ($shop['status'] === 'pending'): ?>
                                <div class="inline-hint"><?= icon('clock') ?> Submitted for administrator review.</div>
                            <?php endif; ?>
                        </div>
                        <div class="owner-shop-actions">
                            <a class="btn btn-outline btn-sm" href="<?= url('/owner/shops/' . (int) $shop['id'] . '/edit') ?>"><?= icon('edit') ?> Manage</a>
                            <a class="btn btn-ghost btn-sm" href="<?= url('/shop/' . (int) $shop['id']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Preview</a>
                            <?php if ($shop['status'] !== 'approved'): ?>
                                <form method="post" action="<?= url('/owner/shops/' . (int) $shop['id'] . '/submit') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('arrow-right') ?> Submit</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="dashboard-two-col">
        <section class="panel">
            <div class="panel-head">
                <div><h2>Recent reviews</h2><p>The latest feedback across your shops.</p></div>
                <a class="text-link" href="<?= url('/owner/reviews') ?>">All reviews <?= icon('arrow-right') ?></a>
            </div>

            <?php if ($recentReviews === []): ?>
                <div class="empty-state empty-state-sm">
                    <span class="empty-icon"><?= icon('star') ?></span>
                    <h3>No reviews yet</h3>
                    <p>Once customers review your shops, their feedback will appear here.</p>
                </div>
            <?php else: ?>
                <div class="mini-review-list">
                    <?php foreach ($recentReviews as $review): ?>
                        <article class="mini-review">
                            <div class="avatar avatar-sm"><?= e(initials($review['user_name'])) ?></div>
                            <div>
                                <div class="mini-review-head">
                                    <strong><?= e($review['user_name']) ?></strong>
                                    <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                                    <?php if ($review['status'] !== 'published'): ?><?= status_badge($review['status']) ?><?php endif; ?>
                                </div>
                                <p><?= e(truncate((string) $review['body'], 120)) ?></p>
                                <span class="mini-review-meta"><?= e($review['shop_name']) ?> · <?= e(time_ago($review['created_at'])) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <aside class="panel panel-tips">
            <div class="panel-head">
                <div><h2>Listing checklist</h2><p>Complete listings get more customer confidence.</p></div>
            </div>
            <ul class="checklist">
                <li class="<?= $shops !== [] ? 'is-done' : '' ?>"><?= icon($shops !== [] ? 'check-circle' : 'circle') ?> Add your shop details</li>
                <li class="<?= $shops !== [] ? 'is-done' : '' ?>"><?= icon($shops !== [] ? 'check-circle' : 'circle') ?> Pin your exact location</li>
                <li><?= icon('image') ?> Upload a cover photo and gallery</li>
                <li><?= icon('scissors') ?> Add services with real prices</li>
                <li><?= icon('clock') ?> Review your opening hours</li>
                <li><?= icon('arrow-right') ?> Submit for admin approval</li>
            </ul>
            <div class="panel-tip-footer">
                <?= icon('info') ?>
                <p>Owner and shop approvals are handled separately. Both must be approved before your listing appears publicly.</p>
            </div>
        </aside>
    </div>
</div>
