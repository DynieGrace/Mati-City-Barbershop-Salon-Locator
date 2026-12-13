<?php $returnUrl = current_path() . (!empty($_GET) ? '?' . http_build_query($_GET) : ''); ?>
<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Moderation</p>
            <h1>Reviews &amp; ratings</h1>
            <p class="page-head-sub">Hide inappropriate or spam reviews. Hidden reviews and their star ratings stop counting toward public averages.</p>
        </div>
    </header>

    <form class="filter-panel filter-panel-admin" method="get" action="<?= url('/admin/reviews') ?>">
        <div class="filter-search">
            <div class="input-icon"><?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search review, customer or shop…"></div>
        </div>
        <div class="filter-select">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All reviews</option>
                <option value="published" <?= selected($filters['status'], 'published') ?>>Published</option>
                <option value="hidden" <?= selected($filters['status'], 'hidden') ?>>Hidden</option>
            </select>
        </div>
        <button class="btn btn-primary filter-submit" type="submit"><?= icon('filter') ?> Filter</button>
    </form>

    <section class="panel">
        <div class="panel-head">
            <div><h2>Review feed</h2><p><?= (int) $pagination['total'] ?> review<?= (int) $pagination['total'] === 1 ? '' : 's' ?> found.</p></div>
        </div>

        <?php if ($reviews === []): ?>
            <div class="empty-state empty-state-sm"><span class="empty-icon"><?= icon('star') ?></span><h3>No reviews found</h3><p>Try a different status or search term.</p></div>
        <?php else: ?>
            <div class="review-manage-list review-manage-admin">
                <?php foreach ($reviews as $review): ?>
                    <article class="review-manage-item <?= $review['status'] === 'hidden' ? 'is-hidden-review' : '' ?>">
                        <div class="avatar"><?= e(initials($review['user_name'])) ?></div>
                        <div class="review-manage-body">
                            <div class="review-manage-head">
                                <div>
                                    <strong><?= e($review['user_name']) ?></strong>
                                    <span><?= e($review['user_email']) ?> · <?= e(time_ago($review['created_at'])) ?></span>
                                </div>
                                <div class="review-manage-rating">
                                    <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                                    <?= status_badge($review['status']) ?>
                                </div>
                            </div>
                            <p class="review-shop-link"><?= icon('store') ?> <a href="<?= url('/shop/' . (int) $review['shop_id']) ?>" target="_blank" rel="noopener"><?= e($review['shop_name']) ?></a></p>
                            <?php if (!empty($review['title'])): ?><h3><?= e($review['title']) ?></h3><?php endif; ?>
                            <p><?= nl2br(e($review['body'])) ?></p>
                            <div class="review-mod-actions">
                                <form method="post" action="<?= url('/admin/reviews/' . (int) $review['id'] . '/status') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $review['status'] === 'published' ? 'hidden' : 'published' ?>">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button class="btn btn-outline btn-xs" type="submit"><?= icon($review['status'] === 'published' ? 'eye-off' : 'eye') ?> <?= $review['status'] === 'published' ? 'Hide review' : 'Publish review' ?></button>
                                </form>
                                <form method="post" action="<?= url('/admin/reviews/' . (int) $review['id'] . '/delete') ?>" data-confirm="Delete this review permanently?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-danger-ghost btn-xs" type="submit"><?= icon('trash') ?> Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?= pagination_html($pagination) ?>
        <?php endif; ?>
    </section>
</div>
