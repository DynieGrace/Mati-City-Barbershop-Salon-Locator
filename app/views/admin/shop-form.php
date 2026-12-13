<div class="dashboard-page">
    <div class="page-head page-head-compact">
        <div>
            <a class="back-link" href="<?= url('/admin/shops') ?>"><?= icon('chevron-left') ?> Back to shops</a>
            <h1>Add a shop record</h1>
            <p class="page-head-sub">Create a listing on behalf of an owner. You can add services and photos after saving.</p>
        </div>
    </div>

    <div class="form-layout">
        <form class="shop-form" method="post" action="<?= e($action) ?>" data-loading>
            <?= csrf_field() ?>
            <?php $admin = true; require BASE_PATH . '/app/views/partials/shop-form-fields.php'; ?>
            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= url('/admin/shops') ?>">Cancel</a>
                <button class="btn btn-primary btn-lg" type="submit"><?= icon('check') ?> Create shop</button>
            </div>
        </form>

        <aside class="form-aside">
            <div class="aside-card">
                <h3><?= icon('shield') ?> Verification rules</h3>
                <ul class="aside-list">
                    <li>The owner account must be approved before a shop can appear publicly.</li>
                    <li>Check the exact map pin against the written address.</li>
                    <li>Set the status to <strong>Approved</strong> only after verifying the details.</li>
                </ul>
            </div>
            <div class="aside-card aside-card-accent">
                <h3><?= icon('info') ?> Public visibility</h3>
                <p>A shop is public only when <strong>shop status = approved</strong>, <strong>owner status = approved</strong>, and the owner account is active.</p>
            </div>
        </aside>
    </div>
</div>
