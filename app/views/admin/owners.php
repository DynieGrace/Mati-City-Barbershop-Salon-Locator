<?php $returnUrl = current_path() . (!empty($_GET) ? '?' . http_build_query($_GET) : ''); ?>
<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Verification queue</p>
            <h1>Shop owners</h1>
            <p class="page-head-sub">Approve or reject owner applications. Only approved owners can publish shop listings.</p>
        </div>
    </header>

    <form class="filter-panel filter-panel-admin" method="get" action="<?= url('/admin/owners') ?>">
        <div class="filter-search">
            <div class="input-icon"><?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name, email or permit…"></div>
        </div>
        <div class="filter-select">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <option value="pending" <?= selected($filters['status'], 'pending') ?>>Pending</option>
                <option value="approved" <?= selected($filters['status'], 'approved') ?>>Approved</option>
                <option value="rejected" <?= selected($filters['status'], 'rejected') ?>>Rejected</option>
            </select>
        </div>
        <button class="btn btn-primary filter-submit" type="submit"><?= icon('filter') ?> Filter</button>
    </form>

    <section class="panel panel-table">
        <div class="panel-head">
            <div><h2>Owner accounts</h2><p><?= (int) $pagination['total'] ?> account<?= (int) $pagination['total'] === 1 ? '' : 's' ?> found.</p></div>
        </div>

        <?php if ($owners === []): ?>
            <div class="empty-state empty-state-sm"><span class="empty-icon"><?= icon('users') ?></span><h3>No owners match this filter</h3><p>Try a different search or status.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Owner</th>
                            <th>Business permit</th>
                            <th>Shops</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th class="th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($owners as $owner): ?>
                            <tr>
                                <td>
                                    <div class="table-person">
                                        <span class="avatar avatar-sm"><?= e(initials($owner['owner_name'])) ?></span>
                                        <div>
                                            <strong><?= e($owner['owner_name']) ?></strong>
                                            <span><?= e($owner['email']) ?></span>
                                            <span><?= e($owner['contact_number']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($owner['business_permit'] ?: '—') ?></td>
                                <td>
                                    <span class="table-strong"><?= (int) $owner['shop_count'] ?></span>
                                    <?php if ((int) $owner['pending_shops'] > 0): ?><span class="badge badge-pending"><?= (int) $owner['pending_shops'] ?> pending</span><?php endif; ?>
                                </td>
                                <td>
                                    <?= status_badge($owner['approval_status']) ?>
                                    <?php if ($owner['user_status'] !== 'active'): ?><span class="badge badge-suspended">Suspended</span><?php endif; ?>
                                </td>
                                <td><span class="table-muted"><?= e(format_date($owner['registered_at'])) ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($owner['approval_status'] !== 'approved'): ?>
                                            <form method="post" action="<?= url('/admin/owners/' . (int) $owner['id'] . '/approve') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                <button class="btn btn-primary btn-xs" type="submit"><?= icon('check') ?> Approve</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($owner['approval_status'] !== 'rejected'): ?>
                                            <details class="row-details">
                                                <summary class="btn btn-danger-ghost btn-xs"><?= icon('x-circle') ?> Reject</summary>
                                                <form class="row-details-panel" method="post" action="<?= url('/admin/owners/' . (int) $owner['id'] . '/reject') ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                    <label for="notes-<?= (int) $owner['id'] ?>">Reason for rejection</label>
                                                    <textarea id="notes-<?= (int) $owner['id'] ?>" name="admin_notes" rows="3" maxlength="500" placeholder="Explain what the owner needs to fix…" required></textarea>
                                                    <button class="btn btn-danger btn-sm" type="submit">Confirm rejection</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                        <a class="btn btn-ghost btn-xs" href="<?= url('/admin/shops?q=' . urlencode($owner['email'])) ?>">Shops</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= pagination_html($pagination) ?>
        <?php endif; ?>
    </section>
</div>
