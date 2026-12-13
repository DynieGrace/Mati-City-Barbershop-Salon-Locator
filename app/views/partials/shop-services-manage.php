<?php
/** @var array $services */
/** @var string $actionBase */
$rootBase = preg_replace('#/shops/\d+$#', '', $actionBase);
?>
<div class="manage-panel">
    <div class="panel-head">
        <div>
            <h2>Services &amp; prices</h2>
            <p>Customers see this menu on your public shop page. Prices are in Philippine pesos.</p>
        </div>
        <span class="panel-count"><?= count($services) ?> total</span>
    </div>

    <form class="inline-add-form" method="post" action="<?= url($actionBase . '/services') ?>" data-loading>
        <?= csrf_field() ?>
        <div class="inline-add-head"><?= icon('plus') ?><strong>Add a service</strong></div>
        <div class="form-grid form-grid-service">
            <div class="field">
                <label for="service-name">Service name</label>
                <input type="text" id="service-name" name="name" maxlength="100" required placeholder="e.g. Skin Fade">
            </div>
            <div class="field">
                <label for="service-price">Price (₱)</label>
                <input type="number" id="service-price" name="price" min="0" max="100000" step="0.01" required placeholder="150">
            </div>
            <div class="field">
                <label for="service-duration">Duration (min)</label>
                <input type="number" id="service-duration" name="duration_minutes" min="1" max="600" placeholder="30">
            </div>
            <div class="field form-col-2">
                <label for="service-description">Description <span class="optional">optional</span></label>
                <input type="text" id="service-description" name="description" maxlength="400" placeholder="Short description of what's included">
            </div>
            <div class="field">
                <label>&nbsp;</label>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Add</button>
            </div>
        </div>
    </form>

    <?php if ($services === []): ?>
        <div class="empty-state empty-state-sm">
            <span class="empty-icon"><?= icon('scissors') ?></span>
            <h3>No services yet</h3>
            <p>Add your haircuts, shaves, colouring or spa treatments so customers know what to expect.</p>
        </div>
    <?php else: ?>
        <div class="service-manage-list">
            <?php foreach ($services as $service): ?>
                <details class="manage-row <?= (int) $service['is_active'] === 0 ? 'is-inactive' : '' ?>">
                    <summary>
                        <span class="manage-row-title">
                            <strong><?= e($service['name']) ?></strong>
                            <span><?= e(format_price($service['price'])) ?><?php if ($service['duration_minutes']): ?> · <?= (int) $service['duration_minutes'] ?> min<?php endif; ?></span>
                        </span>
                        <?php if ((int) $service['is_active'] === 0): ?><span class="badge badge-hidden">Hidden</span><?php endif; ?>
                        <?= icon('chevron-down') ?>
                    </summary>
                    <div class="manage-row-body">
                        <form method="post" action="<?= url($rootBase . '/services/' . (int) $service['id']) ?>" class="form-grid form-grid-service" data-loading>
                            <?= csrf_field() ?>
                            <div class="field">
                                <label>Service name</label>
                                <input type="text" name="name" value="<?= e($service['name']) ?>" maxlength="100" required>
                            </div>
                            <div class="field">
                                <label>Price (₱)</label>
                                <input type="number" name="price" min="0" max="100000" step="0.01" value="<?= e((string) $service['price']) ?>" required>
                            </div>
                            <div class="field">
                                <label>Duration (min)</label>
                                <input type="number" name="duration_minutes" min="1" max="600" value="<?= e((string) $service['duration_minutes']) ?>">
                            </div>
                            <div class="field form-col-2">
                                <label>Description</label>
                                <input type="text" name="description" value="<?= e($service['description']) ?>" maxlength="400">
                            </div>
                            <div class="field">
                                <label class="check-field">
                                    <input type="checkbox" name="is_active" value="1" <?= checked((int) $service['is_active'] === 1) ?>>
                                    <span>Visible to customers</span>
                                </label>
                            </div>
                            <div class="form-col-full inline-row-actions">
                                <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Save</button>
                            </div>
                        </form>
                        <form method="post" action="<?= url($rootBase . '/services/' . (int) $service['id'] . '/delete') ?>" data-confirm="Delete this service? This cannot be undone.">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash') ?> Delete service</button>
                        </form>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
