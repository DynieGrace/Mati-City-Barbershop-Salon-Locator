<div class="dashboard-page">
    <div class="page-head page-head-compact">
        <div>
            <a class="back-link" href="<?= url('/owner') ?>"><?= icon('chevron-left') ?> Back to dashboard</a>
            <h1>Add a new shop</h1>
            <p class="page-head-sub">Create your listing. After saving, you can add services and photos before submitting it for review.</p>
        </div>
    </div>

    <?php if ($owner['approval_status'] !== 'approved'): ?>
        <div class="notice notice-warning">
            <?= icon('clock') ?>
            <p><strong>Owner verification pending.</strong> You can complete this listing now, but it will not be public until your owner account and shop are both approved.</p>
        </div>
    <?php endif; ?>

    <div class="form-layout">
        <form class="shop-form" method="post" action="<?= e($action) ?>" data-loading>
            <?= csrf_field() ?>
            <?php require BASE_PATH . '/app/views/partials/shop-form-fields.php'; ?>

            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= url('/owner') ?>">Cancel</a>
                <button class="btn btn-primary btn-lg" type="submit"><?= icon('check') ?> Save shop</button>
            </div>
        </form>

        <aside class="form-aside">
            <div class="aside-card">
                <h3><?= icon('info') ?> Before you publish</h3>
                <ul class="aside-list">
                    <li>Use the shop's real, complete name.</li>
                    <li>Pin the exact location — not just the barangay.</li>
                    <li>Set realistic chair/station counts and capacity.</li>
                    <li>After saving, add at least three services and a photo.</li>
                </ul>
            </div>
            <div class="aside-card aside-card-accent">
                <h3><?= icon('shield') ?> Approval process</h3>
                <p>New shops start as <strong>Pending</strong>. An administrator verifies the owner, details and pin before the listing appears in the directory and map.</p>
            </div>
        </aside>
    </div>
</div>
