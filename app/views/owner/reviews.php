<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Customer feedback</p>
            <h1>Reviews &amp; ratings</h1>
            <p class="page-head-sub">Every published and moderated review across your shop listings.</p>
        </div>
    </header>

    <section class="panel">
        <div class="panel-head">
            <div><h2>All reviews</h2><p>Hidden reviews are excluded from your public rating.</p></div>
            <span class="panel-count"><?= count($reviews) ?> total</span>
        </div>

        <?php if ($reviews === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('star') ?></span>
                <h3>No reviews yet</h3>
                <p>When customers review your shops, their feedback will appear here. Make sure your listing is complete and public to start collecting reviews.</p>
            </div>
        <?php else: ?>
            <div class="review-manage-list">
                <?php foreach ($reviews as $review): ?>
                    <article class="review-manage-item">
                        <div class="avatar"><?= e(initials($review['user_name'])) ?></div>
                        <div class="review-manage-body">
                            <div class="review-manage-head">
                                <div>
                                    <strong><?= e($review['user_name']) ?></strong>
                                    <span><?= e(time_ago($review['created_at'])) ?></span>
                                </div>
                                <div class="review-manage-rating">
                                    <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                                    <?= status_badge($review['status']) ?>
                                </div>
                            </div>
                            <p class="review-shop-link"><?= icon('store') ?> <a href="<?= url('/owner/shops/' . (int) $review['shop_id'] . '/edit?tab=reviews') ?>"><?= e($review['shop_name']) ?></a></p>
                            <?php if (!empty($review['title'])): ?><h3><?= e($review['title']) ?></h3><?php endif; ?>
                            <p><?= nl2br(e($review['body'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
