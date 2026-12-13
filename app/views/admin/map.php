<div class="dashboard-page dashboard-page-map">
    <header class="page-head page-head-compact">
        <div>
            <p class="eyebrow">City overview</p>
            <h1>All registered shops</h1>
            <p class="page-head-sub">Inspect every pinned shop record, including pending and rejected listings.</p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-outline" href="<?= url('/admin/shops') ?>"><?= icon('filter') ?> Manage list</a>
        </div>
    </header>

    <div class="admin-map-shell">
        <div class="admin-map-toolbar">
            <div class="map-kind-tabs" data-admin-map-tabs>
                <button type="button" class="is-active" data-status="">All <span><?= count($shops) ?></span></button>
                <button type="button" data-status="approved">Approved</button>
                <button type="button" data-status="pending">Pending</button>
                <button type="button" data-status="rejected">Rejected</button>
                <button type="button" data-status="archived">Archived</button>
            </div>
            <div class="admin-map-legend">
                <span><i class="legend-dot status-approved"></i> Approved</span>
                <span><i class="legend-dot status-pending"></i> Pending</span>
                <span><i class="legend-dot status-rejected"></i> Rejected</span>
            </div>
            <p class="map-status" data-admin-map-status>Showing all shop records with a pinned location.</p>
        </div>
        <div id="admin-city-map" class="admin-city-map" role="application" aria-label="Map of all registered shops"></div>
    </div>
</div>

<script>
window.MATI_ADMIN_SHOPS = <?= json_encode($shops, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
