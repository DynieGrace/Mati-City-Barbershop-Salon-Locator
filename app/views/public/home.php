<section class="hero">
    <div class="hero-texture" aria-hidden="true"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow"><?= icon('map-pin') ?> Mati City · Davao Oriental</p>
            <h1>Find your next<br><em>good hair day.</em></h1>
            <p class="hero-lead">Discover trusted barbershops and salons around Mati City. Compare services, check prices, read real reviews and find your way there — all in one place.</p>

            <form class="hero-search" method="get" action="<?= url('/shops') ?>">
                <div class="hero-search-field">
                    <?= icon('search') ?>
                    <input type="search" name="q" placeholder="Search a shop, service or street…" aria-label="Search shops">
                </div>
                <div class="hero-search-select">
                    <?= icon('store') ?>
                    <select name="category" aria-label="Category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('search') ?> Find shops</button>
            </form>

            <div class="hero-quicklinks">
                <span>Popular:</span>
                <a href="<?= url('/shops?kind=barbershop') ?>">Barbershops</a>
                <a href="<?= url('/shops?kind=salon') ?>">Salons &amp; spas</a>
                <a href="<?= url('/map') ?>">Near me</a>
            </div>

            <dl class="hero-stats">
                <div>
                    <dt>Verified shops</dt>
                    <dd><?= (int) $stats['shops'] ?><span>+</span></dd>
                </div>
                <div>
                    <dt>Average rating</dt>
                    <dd><?= e(number_format((float) $stats['rating'], 1)) ?><span>/5</span></dd>
                </div>
                <div>
                    <dt>Barangays covered</dt>
                    <dd><?= (int) $stats['barangays'] ?><span>+</span></dd>
                </div>
            </dl>
        </div>

        <div class="hero-visual">
            <div class="hero-map-frame">
                <div class="hero-map-head">
                    <div>
                        <span class="live-dot"></span>
                        <strong>Live shop map</strong>
                    </div>
                    <span><?= count($mapShops) ?> locations</span>
                </div>
                <div id="home-map" class="hero-map" role="application" aria-label="Map of barbershops and salons in Mati City"></div>
                <div class="hero-map-overlay">
                    <span><?= icon('scissors') ?> Barbershops</span>
                    <span><?= icon('sparkles') ?> Salons</span>
                </div>
            </div>
            <div class="hero-float-card">
                <span class="hero-float-icon"><?= icon('star') ?></span>
                <div>
                    <strong><?= e(number_format((float) $stats['rating'], 1)) ?> out of 5</strong>
                    <span><?= (int) $stats['reviews'] ?> customer reviews</span>
                </div>
            </div>
            <div class="hero-stamp" aria-hidden="true">
                <span>CITY<br>VERIFIED</span>
            </div>
        </div>
    </div>
</section>

<section class="section section-categories">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Browse by category</p>
                <h2>Whatever you need,<br>there's a chair for it.</h2>
            </div>
            <a class="text-link" href="<?= url('/shops') ?>">See all shops <?= icon('arrow-right') ?></a>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="<?= url('/shops?category=' . (int) $category['id']) ?>" data-reveal>
                    <span class="category-icon"><?= category_icon($category['icon']) ?></span>
                    <div>
                        <h3><?= e($category['name']) ?></h3>
                        <p><?= e(truncate((string) $category['description'], 72)) ?></p>
                    </div>
                    <span class="category-count"><?= (int) $category['shop_count'] ?> shop<?= (int) $category['shop_count'] === 1 ? '' : 's' ?> <?= icon('arrow-right') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-featured">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Hand-picked in Mati</p>
                <h2>Featured shops</h2>
            </div>
            <a class="text-link" href="<?= url('/shops') ?>">Open directory <?= icon('arrow-right') ?></a>
        </div>

        <?php if ($featured === []): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('store') ?></span>
                <h3>No approved shops yet</h3>
                <p>Shop listings will appear here once they have been verified by the administrator.</p>
            </div>
        <?php else: ?>
            <div class="shop-grid">
                <?php foreach ($featured as $shop): ?>
                    <?php require BASE_PATH . '/app/views/partials/shop-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="featured-footnote">
            <span><?= icon('shield') ?> Every featured shop is approved and location-verified by the city administrator.</span>
            <a href="<?= url('/map') ?>"><?= icon('map-pin') ?> Explore the city map</a>
        </div>
    </div>
</section>

<section class="section how-section">
    <div class="container how-grid">
        <div class="how-copy">
            <p class="eyebrow eyebrow-light">A local directory, built properly</p>
            <h2>From “I need a cut”<br>to <em>“I'm in the chair.”</em></h2>
            <p>The Mati City Barbershop &amp; Salon Locator brings the city's barbershops and salons together. Browse verified listings, check what a service actually costs, then get directions in one tap.</p>
            <a class="btn btn-cream" href="<?= url('/shops') ?>">Start exploring <?= icon('arrow-right') ?></a>
        </div>

        <div class="how-steps">
            <div class="how-step">
                <span class="step-num">01</span>
                <div>
                    <h3>Search your way</h3>
                    <p>Filter by category, barangay, service or price. Or let the map show you what's nearby.</p>
                </div>
            </div>
            <div class="how-step">
                <span class="step-num">02</span>
                <div>
                    <h3>Know before you go</h3>
                    <p>See services, fees, chairs or stations, capacity, photos and real opening hours.</p>
                </div>
            </div>
            <div class="how-step">
                <span class="step-num">03</span>
                <div>
                    <h3>Get directions</h3>
                    <p>Open the exact pinned location in Google Maps or OpenStreetMap and head straight there.</p>
                </div>
            </div>
            <div class="how-local">
                <?= icon('heart') ?>
                <p><strong>Made for Mati.</strong> Listings are maintained by verified local owners and reviewed by administrators — not scraped from a global database.</p>
            </div>
        </div>
    </div>
</section>

<?php if ($reviews !== []): ?>
<section class="section section-reviews">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Word on the street</p>
                <h2>Real reviews from the city</h2>
            </div>
            <span class="section-meta"><?= (int) $stats['reviews'] ?> published reviews</span>
        </div>

        <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
                <article class="review-card" data-reveal>
                    <div class="review-card-head">
                        <?= star_rating($review['stars'] !== null ? (float) $review['stars'] : 0) ?>
                        <span class="review-date"><?= e(time_ago($review['created_at'])) ?></span>
                    </div>
                    <?php if (!empty($review['title'])): ?>
                        <h3><?= e($review['title']) ?></h3>
                    <?php endif; ?>
                    <blockquote><?= e(truncate((string) $review['body'], 190)) ?></blockquote>
                    <footer>
                        <span class="avatar avatar-sm"><?= e(initials($review['user_name'])) ?></span>
                        <div>
                            <strong><?= e($review['user_name']) ?></strong>
                            <a href="<?= url('/shop/' . (int) $review['shop_id']) ?>"><?= e($review['shop_name']) ?></a>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section owner-cta-section">
    <div class="container">
        <div class="owner-cta">
            <div class="owner-cta-art" aria-hidden="true">
                <span class="owner-cta-scissors"><?= icon('scissors') ?></span>
                <span class="owner-cta-ring ring-1"></span>
                <span class="owner-cta-ring ring-2"></span>
            </div>
            <div class="owner-cta-copy">
                <p class="eyebrow">Own a barbershop or salon?</p>
                <h2>Get your business<br><em>on the map.</em></h2>
                <p>Create an owner account, add your services, fees and exact location, and submit your shop for verification. It's free to be listed.</p>
                <div class="owner-cta-actions">
                    <a class="btn btn-primary" href="<?= url('/list-your-shop') ?>">List your shop <?= icon('arrow-right') ?></a>
                    <a class="text-link" href="<?= url('/about') ?>">How approval works</a>
                </div>
            </div>
            <div class="owner-cta-list">
                <div><?= icon('check-circle') ?><span>Owner account verification</span></div>
                <div><?= icon('check-circle') ?><span>Shop details &amp; location review</span></div>
                <div><?= icon('check-circle') ?><span>Unlimited services &amp; photos</span></div>
                <div><?= icon('check-circle') ?><span>Customer reviews &amp; ratings</span></div>
            </div>
        </div>
    </div>
</section>

<script>
window.MATI_MAP_SHOPS = <?= json_encode($mapShops, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
