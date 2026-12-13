<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Taxonomy</p>
            <h1>Shop categories</h1>
            <p class="page-head-sub">Categories power directory filters, home page browsing and map type filters.</p>
        </div>
    </header>

    <div class="settings-layout">
        <section class="panel">
            <div class="panel-head">
                <div><h2>Existing categories</h2><p>Delete is disabled while a category is still assigned to shops.</p></div>
                <span class="panel-count"><?= count($categories) ?> categories</span>
            </div>

            <div class="category-manage-list">
                <?php foreach ($categories as $category): ?>
                    <details class="category-manage-row">
                        <summary>
                            <span class="category-icon category-icon-sm"><?= category_icon($category['icon']) ?></span>
                            <span class="category-manage-title">
                                <strong><?= e($category['name']) ?></strong>
                                <span><?= e(shop_kind_label($category['kind'])) ?> · <?= (int) $category['shop_count'] ?> shop<?= (int) $category['shop_count'] === 1 ? '' : 's' ?></span>
                            </span>
                            <?= icon('chevron-down') ?>
                        </summary>
                        <div class="category-manage-body">
                            <form method="post" action="<?= url('/admin/categories/' . (int) $category['id']) ?>" class="form-grid" data-loading>
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label>Name</label>
                                    <input type="text" name="name" value="<?= e($category['name']) ?>" maxlength="60" required>
                                </div>
                                <div class="field">
                                    <label>Type</label>
                                    <select name="kind">
                                        <option value="barbershop" <?= selected($category['kind'], 'barbershop') ?>>Barbershop</option>
                                        <option value="salon" <?= selected($category['kind'], 'salon') ?>>Salon</option>
                                        <option value="both" <?= selected($category['kind'], 'both') ?>>Both / unisex</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label>Icon</label>
                                    <select name="icon">
                                        <?php foreach (['scissors' => 'Scissors', 'sparkles' => 'Sparkles', 'flower' => 'Flower', 'spa' => 'Spa', 'brush' => 'Brush', 'star' => 'Star'] as $iconKey => $iconLabel): ?>
                                            <option value="<?= e($iconKey) ?>" <?= selected($category['icon'], $iconKey) ?>><?= e($iconLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field form-col-full">
                                    <label>Description</label>
                                    <textarea name="description" rows="2" maxlength="300"><?= e($category['description']) ?></textarea>
                                </div>
                                <div class="form-col-full inline-row-actions">
                                    <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Save category</button>
                                </div>
                            </form>
                            <form method="post" action="<?= url('/admin/categories/' . (int) $category['id'] . '/delete') ?>" data-confirm="Delete this category? This cannot be undone." class="category-delete-form">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger-ghost btn-sm" type="submit" <?= (int) $category['shop_count'] > 0 ? 'disabled title="Reassign shops first"' : '' ?>><?= icon('trash') ?> Delete</button>
                                <?php if ((int) $category['shop_count'] > 0): ?><span class="small-note">In use — reassign shops first.</span><?php endif; ?>
                            </form>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="form-aside">
            <form class="panel" method="post" action="<?= url('/admin/categories') ?>" data-loading>
                <?= csrf_field() ?>
                <div class="panel-head">
                    <div><h2>Add category</h2><p>Create a new filter option.</p></div>
                </div>
                <div class="field">
                    <label for="new-name">Name</label>
                    <input type="text" id="new-name" name="name" value="<?= e($values['name'] ?? '') ?>" maxlength="60" required placeholder="e.g. Grooming Lounge">
                    <?php if ($error = field_error($errors, 'name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="new-kind">Type</label>
                    <select id="new-kind" name="kind">
                        <option value="barbershop" <?= selected($values['kind'] ?? 'both', 'barbershop') ?>>Barbershop</option>
                        <option value="salon" <?= selected($values['kind'] ?? 'both', 'salon') ?>>Salon</option>
                        <option value="both" <?= selected($values['kind'] ?? 'both', 'both') ?>>Both / unisex</option>
                    </select>
                </div>
                <div class="field">
                    <label for="new-icon">Icon</label>
                    <select id="new-icon" name="icon">
                        <?php foreach (['scissors' => 'Scissors', 'sparkles' => 'Sparkles', 'flower' => 'Flower', 'spa' => 'Spa', 'brush' => 'Brush', 'star' => 'Star'] as $iconKey => $iconLabel): ?>
                            <option value="<?= e($iconKey) ?>" <?= selected($values['icon'] ?? 'scissors', $iconKey) ?>><?= e($iconLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="new-description">Description</label>
                    <textarea id="new-description" name="description" rows="3" maxlength="300" placeholder="A sentence shown on the home page category card."><?= e($values['description'] ?? '') ?></textarea>
                    <?php if ($error = field_error($errors, 'description')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Add category</button>
            </form>

            <div class="aside-card">
                <h3><?= icon('info') ?> Type meanings</h3>
                <ul class="aside-list">
                    <li><strong>Barbershop</strong> appears under barbershop map and directory filters.</li>
                    <li><strong>Salon</strong> appears under salon filters.</li>
                    <li><strong>Both</strong> appears in both groups.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
