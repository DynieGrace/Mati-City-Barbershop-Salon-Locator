<?php
$cover = $photos[0]['file_path'] ?? null;
$ratingAvg = $shop['rating_avg'] !== null ? (float) $shop['rating_avg'] : 0.0;
$reviewTotal = array_sum($breakdown);
$todayKey = strtolower(date('l'));
$hours = decode_hours($shop['operating_hours']);
$phoneHref = preg_replace('/[^0-9+]/', '', $shop['contact_number']);
$directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . $shop['latitude'] . ',' . $shop['longitude'];
$osmUrl = 'https://www.openstreetmap.org/directions?to=' . $shop['latitude'] . '%2C' . $shop['longitude'];
$user = current_user();
$stationLabel = (int) $shop['chairs'] > 0 ? 'Barber chairs' : 'Salon stations';
$stationValue = (int) $shop['chairs'] > 0 ? (int) $shop['chairs'] : (int) $shop['stations'];
?>
<div class="shop-page">
    <div class="container">
        <nav class="breadcrumbs breadcrumbs-dark" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a><span>/</span>
            <a href="<?= url('/shops') ?>">Directory</a><span>/</span>
            <span><?= e($shop['name']) ?></span>
        </nav>

        <?php if (!$isPublic): ?>
            <div class="notice notice-warning preview-notice">
                <?= icon('eye') ?>
                <p><strong>Private preview.</strong> This listing is currently <strong><?= e($shop['status']) ?></strong> and only visible to you and administrators. It will appear publicly once approved.</p>
            </div>
        <?php endif; ?>

        <div class="shop-gallery" data-gallery>
            <?php if ($photos === []): ?>
                <div class="gallery-main">
                    <img src="<?= asset('img/shop-placeholder.svg') ?>" alt="<?= e($shop['name']) ?>">
                </div>
            <?php else: ?>
                <button class="gallery-main" type="button" data-lightbox-src="<?= e(photo_url($photos[0]['file_path'])) ?>" data-lightbox-caption="<?= e($photos[0]['caption'] ?? $shop['name']) ?>" aria-label="Open photo gallery">
                    <img src="<?= e(photo_url($photos[0]['file_path'])) ?>" alt="<?= e($shop['name']) ?> — <?= e($photos[0]['caption'] ?? 'shop photo') ?>">
                    <span class="gallery-count"><?= icon('image') ?> <?= count($photos) ?> photo<?= count($photos) === 1 ? '' : 's' ?></span>
                </button>
                <div class="gallery-thumbs">
                    <?php foreach (array_slice($photos, 1, 4) as $index => $photo): ?>
                        <button type="button" class="gallery-thumb" data-lightbox-src="<?= e(photo_url($photo['file_path'])) ?>" data-lightbox-caption="<?= e($photo['caption'] ?? $shop['name']) ?>" aria-label="Open photo <?= $index + 2 ?>">
                            <img src="<?= e(photo_url($photo['file_path'])) ?>" alt="<?= e($photo['caption'] ?? $shop['name'] . ' photo') ?>" loading="lazy">
                            <?php if ($index === 3 && count($photos) > 5): ?>
                                <span class="gallery-more">+<?= count($photos) - 5 ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="shop-layout">
            <div class="shop-content">
                <header class="shop-header">
                    <div class="shop-header-badges">
                        <span class="badge badge-kind kind-<?= e($shop['category_kind']) ?>">
                            <?= icon($shop['category_kind'] === 'barbershop' ? 'scissors' : 'sparkles') ?>
                            <?= e($shop['category_name']) ?>
                        </span>
                        <?php if ($isPublic): ?>
                            <span class="badge badge-verified"><?= icon('shield') ?> City verified</span>
                        <?php endif; ?>
                        <span class="open-pill <?= $openState['open'] ? 'is-open' : 'is-closed' ?>"><span class="dot"></span><?= e($openState['label']) ?></span>
                    </div>

                    <div class="shop-title-row">
                        <div>
                            <h1><?= e($shop['name']) ?></h1>
                            <p class="shop-subline"><?= icon('map-pin') ?> <?= e($shop['address']) ?> · <strong><?= e($shop['barangay']) ?></strong></p>
                        </div>
                        <div class="shop-rating-block">
                            <strong><?= $reviewTotal > 0 ? e(number_format($ratingAvg, 1)) : '—' ?></strong>
                            <?= star_rating($ratingAvg) ?>
                            <span><?= $reviewTotal ?> review<?= $reviewTotal === 1 ? '' : 's' ?></span>
                        </div>
                    </div>

                    <div class="shop-actions">
                        <a class="btn btn-primary" href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener"><?= icon('navigation') ?> Get directions</a>
                        <a class="btn btn-outline" href="tel:<?= e($phoneHref) ?>"><?= icon('phone') ?> Call shop</a>
                        <?php if ($isPublic): ?>
                            <a class="btn btn-ghost" href="<?= e($osmUrl) ?>" target="_blank" rel="noopener"><?= icon('external') ?> OpenStreetMap</a>
                        <?php endif; ?>
                    </div>
                </header>

                <section class="content-block">
                    <h2>About this shop</h2>
                    <div class="prose">
                        <?= nl2br(e($shop['description'])) ?>
                    </div>
                    <div class="shop-highlights">
                        <div class="highlight">
                            <span class="highlight-icon"><?= icon('chair') ?></span>
                            <div><strong><?= $stationValue ?></strong><span><?= e($stationLabel) ?></span></div>
                        </div>
                        <div class="highlight">
                            <span class="highlight-icon"><?= icon('users') ?></span>
                            <div><strong><?= (int) $shop['capacity'] ?></strong><span>Max customer capacity</span></div>
                        </div>
                        <div class="highlight">
                            <span class="highlight-icon"><?= icon('tag') ?></span>
                            <div><strong><?= e($shop['price_range']) ?></strong><span><?= e(price_range_label($shop['price_range'])) ?></span></div>
                        </div>
                        <div class="highlight">
                            <span class="highlight-icon"><?= icon('clock') ?></span>
                            <div><strong><?= e($openState['label']) ?></strong><span><?= e($openState['detail']) ?></span></div>
                        </div>
                    </div>
                </section>

                <section class="content-block" id="services">
                    <div class="block-head">
                        <div>
                            <h2>Services &amp; prices</h2>
                            <p>Prices are set directly by the shop owner.</p>
                        </div>
                        <?php if ($services !== []): ?>
                            <span class="block-meta"><?= count($services) ?> service<?= count($services) === 1 ? '' : 's' ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($services === []): ?>
                        <div class="empty-state empty-state-sm">
                            <span class="empty-icon"><?= icon('scissors') ?></span>
                            <h3>Service list coming soon</h3>
                            <p>This shop has not published its service menu yet. Call ahead to ask about availability and pricing.</p>
                        </div>
                    <?php else: ?>
                        <div class="service-list">
                            <?php foreach ($services as $service): ?>
                                <div class="service-row">
                                    <div class="service-info">
                                        <h3><?= e($service['name']) ?></h3>
                                        <?php if (!empty($service['description'])): ?><p><?= e($service['description']) ?></p><?php endif; ?>
                                        <?php if (!empty($service['duration_minutes'])): ?>
                                            <span class="service-duration"><?= icon('clock') ?> approx. <?= (int) $service['duration_minutes'] ?> min</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="service-price"><?= e(format_price($service['price'])) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="content-block">
                    <div class="block-head">
                        <div>
                            <h2>Inside the shop</h2>
                            <p>Sample photographs uploaded by the owner.</p>
                        </div>
                    </div>
                    <?php if ($photos === []): ?>
                        <div class="empty-state empty-state-sm">
                            <span class="empty-icon"><?= icon('camera') ?></span>
                            <h3>No photos yet</h3>
                            <p>The owner has not uploaded any photographs.</p>
                        </div>
                    <?php else: ?>
                        <div class="photo-strip">
                            <?php foreach ($photos as $photo): ?>
                                <button type="button" class="photo-strip-item" data-lightbox-src="<?= e(photo_url($photo['file_path'])) ?>" data-lightbox-caption="<?= e($photo['caption'] ?? $shop['name']) ?>">
                                    <img src="<?= e(photo_url($photo['file_path'])) ?>" alt="<?= e($photo['caption'] ?? $shop['name'] . ' photo') ?>" loading="lazy">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="content-block reviews-block" id="reviews">
                    <div class="block-head">
                        <div>
                            <h2>Reviews &amp; ratings</h2>
                            <p>Honest feedback from registered customers across Mati City.</p>
                        </div>
                        <span class="block-meta"><?= $reviewTotal ?> review<?= $reviewTotal === 1 ? '' : 's' ?></span>
                    </div>

                    <div class="review-summary">
                        <div class="review-score">
                            <strong><?= $reviewTotal > 0 ? e(number_format($ratingAvg, 1)) : '—' ?></strong>
                            <?= star_rating($ratingAvg) ?>
                            <span>Based on <?= $reviewTotal ?> review<?= $reviewTotal === 1 ? '' : 's' ?></span>
                        </div>
                        <div class="rating-bars">
                            <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                                <?php $count = $breakdown[$stars] ?? 0; $percent = $reviewTotal > 0 ? ($count / $reviewTotal) * 100 : 0; ?>
                                <div class="rating-bar-row">
                                    <span><?= $stars ?> ★</span>
                                    <div class="rating-bar"><span style="width:<?= e(number_format($percent, 1, '.', '')) ?>%"></span></div>
                                    <span><?= $count ?></span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php if ($user && $user['role'] === 'customer'): ?>
                        <form class="review-form" method="post" action="<?= url('/shop/' . (int) $shop['id'] . '/review') ?>" data-loading>
                            <?= csrf_field() ?>
                            <div class="review-form-head">
                                <h3><?= $myReview ? 'Update your review' : 'Share your experience' ?></h3>
                                <?php if ($myReview): ?>
                                    <span class="badge badge-<?= e($myReview['status']) ?>"><?= e(status_label($myReview['status'])) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label>Your rating</label>
                                <div class="star-input">
                                    <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                                        <input type="radio" id="rating-<?= $stars ?>" name="rating" value="<?= $stars ?>" <?= checked((int) ($myReview['stars'] ?? 0), $stars) ?> required>
                                        <label for="rating-<?= $stars ?>" title="<?= $stars ?> star<?= $stars === 1 ? '' : 's' ?>">★</label>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="field">
                                <label for="review-title">Review title <span class="optional">optional</span></label>
                                <input type="text" id="review-title" name="title" maxlength="120" value="<?= e($myReview['title'] ?? '') ?>" placeholder="Sum up your visit in a few words">
                            </div>

                            <div class="field">
                                <label for="review-body">Your review</label>
                                <textarea id="review-body" name="body" rows="5" minlength="10" maxlength="2000" required placeholder="What was the service like? How was the staff, the shop and the value?"><?= e($myReview['body'] ?? '') ?></textarea>
                                <p class="field-hint">At least 10 characters. Please keep it honest and respectful.</p>
                            </div>

                            <button class="btn btn-primary" type="submit"><?= icon('star') ?> <?= $myReview ? 'Update review' : 'Post review' ?></button>
                        </form>
                    <?php elseif ($user): ?>
                        <div class="notice notice-info">
                            <?= icon('info') ?>
                            <p>Reviews can be submitted from a customer account. You are signed in as <?= e(ucfirst($user['role'])) ?>.</p>
                        </div>
                    <?php else: ?>
                        <div class="review-cta">
                            <div>
                                <h3>Have you visited <?= e($shop['name']) ?>?</h3>
                                <p>Sign in with a customer account to leave a star rating and review.</p>
                            </div>
                            <div class="review-cta-actions">
                                <a class="btn btn-primary" href="<?= url('/login?next=' . urlencode('/shop/' . (int) $shop['id'] . '#reviews')) ?>">Sign in to review</a>
                                <a class="btn btn-outline" href="<?= url('/register') ?>">Create account</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="review-list">
                        <?php if ($reviews === []): ?>
                            <div class="empty-state empty-state-sm">
                                <span class="empty-icon"><?= icon('star') ?></span>
                                <h3>No reviews yet</h3>
                                <p>Be the first customer to share an experience at this shop.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                                <article class="review-item">
                                    <div class="review-avatar avatar"><?= e(initials($review['user_name'])) ?></div>
                                    <div class="review-item-body">
                                        <div class="review-item-head">
                                            <div>
                                                <strong><?= e($review['user_name']) ?></strong>
                                                <?php if ($user && (int) $user['id'] === (int) $review['user_id']): ?>
                                                    <span class="badge badge-you">You</span>
                                                <?php endif; ?>
                                                <span class="review-item-date"><?= e(time_ago($review['created_at'])) ?></span>
                                            </div>
                                            <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                                        </div>
                                        <?php if (!empty($review['title'])): ?><h3><?= e($review['title']) ?></h3><?php endif; ?>
                                        <p><?= nl2br(e($review['body'])) ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($related !== []): ?>
                    <section class="content-block related-block">
                        <div class="block-head">
                            <div>
                                <h2>Similar shops nearby</h2>
                                <p>More <?= e(strtolower($shop['category_name'])) ?> options in Mati City.</p>
                            </div>
                        </div>
                        <div class="shop-grid shop-grid-small">
                            <?php foreach ($related as $shop): ?>
                                <?php require BASE_PATH . '/app/views/partials/shop-card.php'; ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="shop-sidebar">
                <div class="sidebar-card">
                    <div class="sidebar-map-head">
                        <strong><?= icon('map-pin') ?> Location</strong>
                        <a href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener">Directions <?= icon('external') ?></a>
                    </div>
                    <div id="shop-map" class="shop-map" data-lat="<?= e((string) $shop['latitude']) ?>" data-lng="<?= e((string) $shop['longitude']) ?>" data-name="<?= e($shop['name']) ?>" role="application" aria-label="Map showing <?= e($shop['name']) ?>"></div>
                    <div class="sidebar-map-foot">
                        <p><?= e($shop['address']) ?></p>
                        <?php if (!empty($shop['landmark'])): ?>
                            <p class="landmark"><?= icon('navigation') ?> <?= e($shop['landmark']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="sidebar-card">
                    <h3><?= icon('clock') ?> Operating hours</h3>
                    <table class="hours-table">
                        <?php foreach (week_days() as $key => $label): ?>
                            <?php $row = $hours[$key]; ?>
                            <tr class="<?= $key === $todayKey ? 'is-today' : '' ?>">
                                <th><?= e($label) ?></th>
                                <td>
                                    <?php if ($row['closed']): ?>
                                        <span class="closed-text">Closed</span>
                                    <?php else: ?>
                                        <?= e(time_12h($row['open'])) ?> – <?= e(time_12h($row['close'])) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                    <p class="hours-note <?= $openState['open'] ? 'is-open' : '' ?>"><?= e($openState['label']) ?> · <?= e($openState['detail']) ?></p>
                </div>

                <div class="sidebar-card">
                    <h3><?= icon('store') ?> Shop details</h3>
                    <dl class="detail-list">
                        <div><dt>Category</dt><dd><?= e($shop['category_name']) ?></dd></div>
                        <div><dt>Barber chairs</dt><dd><?= (int) $shop['chairs'] ?></dd></div>
                        <div><dt>Salon stations</dt><dd><?= (int) $shop['stations'] ?></dd></div>
                        <div><dt>Max capacity</dt><dd><?= (int) $shop['capacity'] ?> customers</dd></div>
                        <div><dt>Price range</dt><dd><?= e($shop['price_range']) ?> · <?= e(price_range_label($shop['price_range'])) ?></dd></div>
                        <div><dt>Barangay</dt><dd><?= e($shop['barangay']) ?></dd></div>
                    </dl>
                </div>

                <div class="sidebar-card sidebar-contact">
                    <h3><?= icon('phone') ?> Contact</h3>
                    <a class="contact-line" href="tel:<?= e($phoneHref) ?>"><?= icon('phone') ?> <?= e($shop['contact_number']) ?></a>
                    <?php if (!empty($shop['email'])): ?>
                        <a class="contact-line" href="mailto:<?= e($shop['email']) ?>"><?= icon('mail') ?> <?= e($shop['email']) ?></a>
                    <?php endif; ?>
                    <a class="btn btn-outline btn-block" href="<?= e($directionsUrl) ?>" target="_blank" rel="noopener"><?= icon('navigation') ?> Get directions</a>
                </div>
            </aside>
        </div>
    </div>
</div>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'HairSalon',
    'name' => $shop['name'],
    'description' => truncate($shop['description'], 300),
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $shop['address'],
        'addressLocality' => 'Mati City',
        'addressRegion' => 'Davao Oriental',
        'addressCountry' => 'PH',
    ],
    'geo' => [
        '@type' => 'GeoCoordinates',
        'latitude' => (float) $shop['latitude'],
        'longitude' => (float) $shop['longitude'],
    ],
    'telephone' => $shop['contact_number'],
    'priceRange' => $shop['price_range'],
    'image' => $cover ? photo_url($cover) : null,
    'aggregateRating' => $reviewTotal > 0 ? [
        '@type' => 'AggregateRating',
        'ratingValue' => round($ratingAvg, 1),
        'reviewCount' => $reviewTotal,
    ] : null,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
</script>
