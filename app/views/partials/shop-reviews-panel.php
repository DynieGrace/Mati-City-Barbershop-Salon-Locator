<?php
/** @var array $reviews */
/** @var array $breakdown */
$total = array_sum($breakdown);
$average = $total > 0 ? array_sum(array_map(static fn ($stars, $count) => $stars * $count, array_keys($breakdown), $breakdown)) / $total : 0;
?>
<div class="manage-panel">
    <div class="panel-head">
        <div>
            <h2>Customer reviews</h2>
            <p>Reviews are written by registered customers. Administrators can hide inappropriate reviews.</p>
        </div>
        <span class="panel-count"><?= $total ?> published rating<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <div class="review-summary review-summary-compact">
        <div class="review-score">
            <strong><?= $total > 0 ? e(number_format($average, 1)) : '—' ?></strong>
            <?= star_rating($average) ?>
            <span><?= $total ?> rating<?= $total === 1 ? '' : 's' ?></span>
        </div>
        <div class="rating-bars">
            <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                <?php $count = $breakdown[$stars] ?? 0; $percent = $total > 0 ? ($count / $total) * 100 : 0; ?>
                <div class="rating-bar-row">
                    <span><?= $stars ?> ★</span>
                    <div class="rating-bar"><span style="width:<?= e(number_format($percent, 1, '.', '')) ?>%"></span></div>
                    <span><?= $count ?></span>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <?php if ($reviews === []): ?>
        <div class="empty-state empty-state-sm">
            <span class="empty-icon"><?= icon('star') ?></span>
            <h3>No reviews yet</h3>
            <p>Reviews from customers will appear here as soon as they are submitted.</p>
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
                        <?php if (!empty($review['title'])): ?><h3><?= e($review['title']) ?></h3><?php endif; ?>
                        <p><?= nl2br(e($review['body'])) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
