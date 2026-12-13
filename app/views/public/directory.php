<?php
$kind = $filters['kind'] ?? '';
$q = $filters['q'] ?? '';
?>
<section class="page-banner page-banner-directory">
    <div class="page-banner-pattern" aria-hidden="true"></div>
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a>
            <span>/</span>
            <span>Directory</span>
        </nav>
        <div class="page-banner-grid">
            <div>
                <p class="eyebrow eyebrow-light">The full list</p>
                <h1>Barbershops &amp; salons<br><em>in Mati City.</em></h1>
                <p>Search by name, barangay, category or service. Every listing below has been reviewed and approved by the city administrator.</p>
            </div>
            <div class="page-banner-stat">
                <strong><?= (int) $pagination['total'] ?></strong>
                <span>shop<?= (int) $pagination['total'] === 1 ? '' : 's' ?> found</span>
            </div>
        </div>
    </div>
</section>

<section class="directory-section">
    <div class="container">
        <form class="filter-panel" method="get" action="<?= url('/shops') ?>" data-filter-form>
            <div class="filter-search">
                <label class="sr-only" for="q">Search</label>
                <div class="input-icon">
                    <?= icon('search') ?>
                    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Shop name, service, street…">
                </div>
            </div>
            <div class="filter-select">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= selected($filters['category'] ?? 0, (int) $category['id']) ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-select">
                <label for="barangay">Barangay</label>
                <select id="barangay" name="barangay">
                    <option value="">All barangays</option>
                    <?php foreach ($barangays as $barangay): ?>
                        <option value="<?= e($barangay) ?>" <?= selected($filters['barangay'] ?? '', $barangay) ?>><?= e($barangay) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-select">
                <label for="service">Service</label>
                <input type="text" id="service" name="service" value="<?= e($filters['service'] ?? '') ?>" placeholder="e.g. fade, rebond">
            </div>
            <div class="filter-select">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <option value="newest" <?= selected($filters['sort'] ?? 'newest', 'newest') ?>>Newest listings</option>
                    <option value="rating" <?= selected($filters['sort'] ?? '', 'rating') ?>>Highest rated</option>
                    <option value="name" <?= selected($filters['sort'] ?? '', 'name') ?>>Name A–Z</option>
                    <option value="price_low" <?= selected($filters['sort'] ?? '', 'price_low') ?>>Lowest price</option>
                    <option value="price_high" <?= selected($filters['sort'] ?? '', 'price_high') ?>>Highest price</option>
                </select>
            </div>
            <input type="hidden" name="kind" value="<?= e($kind) ?>">
            <?php if ($nearMode): ?>
                <input type="hidden" name="lat" value="<?= e((string) $filters['lat']) ?>" data-lat>
                <input type="hidden" name="lng" value="<?= e((string) $filters['lng']) ?>" data-lng>
                <input type="hidden" name="radius" value="<?= e((string) ($filters['radius'] ?? 15)) ?>" data-radius>
            <?php endif; ?>
            <button class="btn btn-primary filter-submit" type="submit"><?= icon('filter') ?> Apply filters</button>
        </form>

        <div class="directory-toolbar">
            <div class="kind-tabs" role="navigation" aria-label="Shop type">
                <a class="<?= $kind === '' ? 'is-active' : '' ?>" href="<?= e(query_url(['kind' => null, 'page' => null])) ?>">All shops</a>
                <a class="<?= $kind === 'barbershop' ? 'is-active' : '' ?>" href="<?= e(query_url(['kind' => 'barbershop', 'page' => null])) ?>"><?= icon('scissors') ?> Barbershops</a>
                <a class="<?= $kind === 'salon' ? 'is-active' : '' ?>" href="<?= e(query_url(['kind' => 'salon', 'page' => null])) ?>"><?= icon('sparkles') ?> Salons &amp; spas</a>
            </div>

            <div class="near-controls">
                <?php if ($nearMode): ?>
                    <span class="near-badge"><?= icon('navigation') ?> Within <?= e((string) ($filters['radius'] ?? 15)) ?> km of you</span>
                    <a class="text-link text-link-muted" href="<?= e(query_url(['lat' => null, 'lng' => null, 'radius' => null, 'sort' => null, 'page' => null])) ?>">Clear location</a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline btn-sm" data-near-me data-form="filter"><?= icon('navigation') ?> Near me</button>
                    <span class="near-hint">Uses your device location</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($shops === []): ?>
            <div class="empty-state empty-state-lg">
                <span class="empty-icon"><?= icon('search') ?></span>
                <h3>No shops match those filters</h3>
                <p>Try a different keyword, widen your barangay search, or clear the filters to see every approved shop in Mati City.</p>
                <a class="btn btn-primary" href="<?= url('/shops') ?>">Clear all filters</a>
            </div>
        <?php else: ?>
            <p class="results-meta">Showing <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong> of <strong><?= (int) $pagination['total'] ?></strong> shops</p>
            <div class="shop-grid shop-grid-directory">
                <?php foreach ($shops as $shop): ?>
                    <?php require BASE_PATH . '/app/views/partials/shop-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination_html($pagination) ?>
        <?php endif; ?>
    </div>
</section>
