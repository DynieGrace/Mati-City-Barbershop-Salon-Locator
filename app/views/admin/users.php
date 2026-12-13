<?php $returnUrl = current_path() . (!empty($_GET) ? '?' . http_build_query($_GET) : ''); ?>
<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Accounts</p>
            <h1>User accounts</h1>
            <p class="page-head-sub">Manage customers, shop owners and administrator access. Suspended owners disappear from public listings.</p>
        </div>
    </header>

    <form class="filter-panel filter-panel-admin" method="get" action="<?= url('/admin/users') ?>">
        <div class="filter-search">
            <div class="input-icon"><?= icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name, email or phone…"></div>
        </div>
        <div class="filter-select">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="">All roles</option>
                <option value="customer" <?= selected($filters['role'], 'customer') ?>>Customers</option>
                <option value="owner" <?= selected($filters['role'], 'owner') ?>>Shop owners</option>
                <option value="admin" <?= selected($filters['role'], 'admin') ?>>Administrators</option>
            </select>
        </div>
        <div class="filter-select">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= selected($filters['status'], 'active') ?>>Active</option>
                <option value="suspended" <?= selected($filters['status'], 'suspended') ?>>Suspended</option>
            </select>
        </div>
        <button class="btn btn-primary filter-submit" type="submit"><?= icon('filter') ?> Filter</button>
    </form>

    <section class="panel panel-table">
        <div class="panel-head">
            <div><h2>All accounts</h2><p><?= (int) $pagination['total'] ?> account<?= (int) $pagination['total'] === 1 ? '' : 's' ?> found.</p></div>
        </div>

        <?php if ($users === []): ?>
            <div class="empty-state empty-state-sm"><span class="empty-icon"><?= icon('users') ?></span><h3>No accounts match this filter</h3><p>Try a different role, status or search term.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Shop details</th>
                            <th>Joined</th>
                            <th class="th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $account): ?>
                            <tr>
                                <td>
                                    <div class="table-person">
                                        <span class="avatar avatar-sm"><?= e(initials($account['name'])) ?></span>
                                        <div>
                                            <strong><?= e($account['name']) ?></strong>
                                            <span><?= e($account['email']) ?></span>
                                            <?php if ($account['phone']): ?><span><?= e($account['phone']) ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-role-<?= e($account['role']) ?>"><?= e(ucfirst($account['role'])) ?></span></td>
                                <td><?= status_badge($account['status']) ?></td>
                                <td>
                                    <?php if ($account['role'] === 'owner'): ?>
                                        <span class="table-muted"><?= (int) $account['shop_count'] ?> shops</span>
                                        <?php if ($account['owner_approval']): ?><?= status_badge($account['owner_approval']) ?><?php endif; ?>
                                    <?php else: ?>
                                        <span class="table-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="table-muted"><?= e(format_date($account['created_at'])) ?><br><?= e(time_ago($account['created_at'])) ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($account['role'] !== 'admin'): ?>
                                            <form method="post" action="<?= url('/admin/users/' . (int) $account['id'] . '/status') ?>" data-confirm="<?= $account['status'] === 'active' ? 'Suspend this account? They will be signed out and hidden from public listings.' : 'Reactivate this account?' ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                                <button class="btn btn-ghost btn-xs" type="submit"><?= icon($account['status'] === 'active' ? 'eye-off' : 'check-circle') ?> <?= $account['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($account['role'] !== 'admin'): ?>
                                            <form method="post" action="<?= url('/admin/users/' . (int) $account['id'] . '/delete') ?>" data-confirm="Delete this account and all related records? This cannot be undone.">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-danger-ghost btn-xs" type="submit"><?= icon('trash') ?> Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="table-muted">Protected</span>
                                        <?php endif; ?>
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
