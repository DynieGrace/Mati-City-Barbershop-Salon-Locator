<section class="map-page">
    <aside class="map-sidebar">
        <div class="map-sidebar-head">
            <p class="eyebrow">Interactive city map</p>
            <h1>Find a shop near you</h1>
            <p>Every pin is an approved, location-verified barbershop or salon in Mati City.</p>
        </div>

        <div class="map-search">
            <div class="input-icon">
                <?= icon('search') ?>
                <input type="search" id="map-search" placeholder="Search shop, service or street…" aria-label="Search the map" data-map-search>
            </div>
        </div>

        <div class="map-kind-tabs" role="group" aria-label="Filter map by shop type">
            <button type="button" class="is-active" data-map-kind="">All</button>
            <button type="button" data-map-kind="barbershop"><?= icon('scissors') ?> Barbershops</button>
            <button type="button" data-map-kind="salon"><?= icon('sparkles') ?> Salons</button>
        </div>

        <div class="map-near-row">
            <button type="button" class="btn btn-outline btn-sm" data-map-near><?= icon('navigation') ?> Near me</button>
            <select data-map-radius aria-label="Search radius">
                <option value="3">Within 3 km</option>
                <option value="5" selected>Within 5 km</option>
                <option value="10">Within 10 km</option>
                <option value="25">Within 25 km</option>
            </select>
        </div>
        <p class="map-status" data-map-status>Showing all approved shops in Mati City.</p>

        <div class="map-list" data-map-list aria-live="polite">
            <div class="map-list-loading">
                <span class="spinner"></span> Loading shops…
            </div>
        </div>

        <noscript>
            <p class="map-noscript">JavaScript is required for the interactive map. You can still <a href="<?= url('/shops') ?>">browse the full shop directory</a>.</p>
        </noscript>
    </aside>

    <div class="map-canvas-wrap">
        <div id="city-map" class="city-map" role="application" aria-label="Map of approved barbershops and salons in Mati City"></div>
        <div class="map-legend">
            <span><i class="legend-pin legend-barbershop"><?= icon('scissors') ?></i> Barbershop</span>
            <span><i class="legend-pin legend-salon"><?= icon('sparkles') ?></i> Salon / spa</span>
            <a href="<?= url('/shops') ?>"><?= icon('filter') ?> Use filters instead</a>
        </div>
        <div class="map-count">
            <strong><?= count($shops) ?></strong>
            <span>approved locations</span>
        </div>
    </div>
</section>

<script>
window.MATI_MAP_SHOPS = <?= json_encode($shops, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.MATI_MAP_PAGE = true;
</script>
