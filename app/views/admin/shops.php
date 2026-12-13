<?php $returnUrl = current_path() . (!empty($_GET) ? '?' . http_build_query($_GET) : ''); ?>
<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Directory management</p>
            <h1>Shop listings</h1>
            <p class="page-head-sub">Verify shop details and locations, feature standout businesses, or remove records.</p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-primary" href="<?= url('/admin/shops/new') ?>"><?= icon('plus') ?> Add shop</a>
        </div>
    </header>

    <form class="filter-panel filter-panel-admin" method="get" action="<?= url('/admin/shops') ?>">
        <div class="filter-search">
            <div class="input-icon"><?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search shop, address or owner…"></div>
        </div>
        <div class="filter-select">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'approved', 'rejected', 'archived'] as $statusValue): ?>
                    <option value="<?= e($statusValue) ?>" <?= selected($filters['status'], $statusValue) ?>><?= e(status_label($statusValue)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-select">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= selected($filters['category'], (int) $category['id']) ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary filter-submit" type="submit"><?= icon('filter') ?> Filter</button>
    </form>

    <section class="panel panel-table">
        <div class="panel-head">
            <div><h2>All listings</h2><p><?= (int) $pagination['total'] ?> shop record<?= (int) $pagination['total'] === 1 ? '' : 's' ?> found.</p></div>
        </div>

        <?php if ($shops === []): ?>
            <div class="empty-state empty-state-sm"><span class="empty-icon"><?= icon('store') ?></span><h3>No shops match this filter</h3><p>Try adjusting the status or search term.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table data-table-shops">
                    <thead>
                        <tr>
                            <th>Shop</th>
                            <th>Owner</th>
                            <th>Location</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th class="th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shops as $shop): ?>
                            <tr>
                                <td>
                                    <div class="table-shop">
                                        <img src="<?= e(shop_cover($shop['cover_path'] ?? null)) ?>" alt="" loading="lazy">
                                        <div>
                                            <strong><a href="<?= url('/shop/' . (int) $shop['id']) ?>" target="_blank" rel="noopener"><?= e($shop['name']) ?></a></strong>
                                            <span><?= e($shop['category_name']) ?> · <?= e($shop['price_range']) ?></span>
                                            <?php if ($shop['is_featured']): ?><span class="badge badge-featured"><?= icon('star') ?> Featured</span><?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="table-strong"><?= e($shop['owner_name']) ?></span>
                                    <span class="table-muted"><?= e($shop['owner_email']) ?></span>
                                    <?php if ($shop['owner_approval'] !== 'approved'): ?><span class="badge badge-pending">Owner <?= e($shop['owner_approval']) ?></span><?php endif; ?>
                                </td>
                                <td>
                                    <span><?= e($shop['barangay']) ?></span>
                                    <span class="table-muted"><?= e(truncate($shop['address'], 38)) ?></span>
                                    <?php if ($shop['latitude'] !== null): ?>
                                        <span class="table-muted"><?= e(number_format((float) $shop['latitude'], 4)) ?>, <?= e(number_format((float) $shop['longitude'], 4)) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-rejected">No pin</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="table-muted"><?= (int) $shop['service_count'] ?> services · <?= (int) $shop['photo_count'] ?> photos</span>
                                    <span class="table-muted"><?= $shop['rating_avg'] !== null ? e(number_format((float) $shop['rating_avg'], 1)) . ' ★ · ' : '' ?><?= (int) $shop['review_count'] ?> reviews</span>
                                </td>
                                <td>
                                    <?= status_badge($shop['status']) ?>
                                    <span class="table-muted"><?= e(time_ago($shop['created_at'])) ?></span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-ghost btn-xs" href="<?= url('/admin/shops/' . (int) $shop['id'] . '/edit') ?>"><?= icon('edit') ?> Manage</a>
                                        <?php if ($shop['status'] === 'pending' && $shop['owner_approval'] === 'approved'): ?>
                                            <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/approve') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                <button class="btn btn-primary btn-xs" type="submit"><?= icon('check') ?> Approve</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($shop['status'] === 'approved'): ?>
                                            <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/feature') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                <button class="btn btn-ghost btn-xs" type="submit"><?= icon('star') ?> <?= $shop['is_featured'] ? 'Unfeature' : 'Feature' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <details class="row-details">
                                            <summary class="btn btn-ghost btn-xs">More</summary>
                                            <div class="row-details-panel row-details-menu">
                                                <?php if ($shop['status'] !== 'rejected'): ?>
                                                    <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/reject') ?>">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                        <label for="reason-<?= (int) $shop['id'] ?>">Rejection reason</label>
                                                        <textarea id="reason-<?= (int) $shop['id'] ?>" name="rejection_reason" rows="3" maxlength="500" placeholder="Reason shown to the owner…" required></textarea>
                                                        <button class="btn btn-danger btn-xs" type="submit"><?= icon('x-circle') ?> Reject listing</button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" action="<?= url('/admin/shops/' . (int) $shop['id'] . '/delete') ?>" data-confirm="Permanently delete this shop with all services, photos and reviews?">
                                                    <?= csrf_field() ?>
                                                    <button class="btn btn-danger-ghost btn-xs" type="submit"><?= icon('trash') ?> Delete shop</button>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= pagination_html($pagination) ?>
        <?php endif; ?>
    </section>
</div>
