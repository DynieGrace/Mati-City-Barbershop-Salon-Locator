<?php
/** @var array $shop */
$openState = shop_open_state($shop['operating_hours']);
$distance = $shop['distance_km'] ?? null;
?>
<article class="shop-card" data-reveal>
    <a class="shop-card-media" href="<?= e(shop_url($shop)) ?>" aria-label="View <?= e($shop['name']) ?>">
        <img src="<?= e(shop_cover($shop['cover_path'] ?? null)) ?>" alt="<?= e($shop['name']) ?> preview" loading="lazy">
        <span class="shop-card-kind kind-<?= e($shop['category_kind']) ?>">
            <?= icon($shop['category_kind'] === 'barbershop' ? 'scissors' : 'sparkles') ?>
            <?= e($shop['category_name']) ?>
        </span>
        <?php if (!empty($shop['is_featured'])): ?>
            <span class="shop-card-featured"><?= icon('star') ?> Featured</span>
        <?php endif; ?>
    </a>
    <div class="shop-card-body">
        <div class="shop-card-top">
            <span class="open-pill <?= $openState['open'] ? 'is-open' : 'is-closed' ?>">
                <span class="dot"></span><?= e($openState['label']) ?>
            </span>
            <?php if ($distance !== null): ?>
                <span class="distance-pill"><?= icon('navigation') ?> <?= e(format_distance($distance)) ?></span>
            <?php endif; ?>
        </div>
        <h3><a href="<?= e(shop_url($shop)) ?>"><?= e($shop['name']) ?></a></h3>
        <p class="shop-card-address"><?= icon('map-pin') ?> <?= e($shop['address']) ?></p>
        <div class="shop-card-rating">
            <?= rating_text($shop['rating_avg'] !== null ? (float) $shop['rating_avg'] : null, (int) $shop['review_count']) ?>
            <?php if ($shop['min_price'] !== null): ?>
                <span class="shop-card-price">From <strong><?= e(format_price($shop['min_price'])) ?></strong></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($shop['services_preview'])): ?>
            <ul class="tag-list" aria-label="Popular services">
                <?php foreach ($shop['services_preview'] as $serviceName): ?>
                    <li><?= e($serviceName) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="shop-card-footer">
            <span class="shop-card-barangay"><?= e($shop['barangay']) ?></span>
            <a class="text-link" href="<?= e(shop_url($shop)) ?>">View shop <?= icon('arrow-right') ?></a>
        </div>
    </div>
</article>
