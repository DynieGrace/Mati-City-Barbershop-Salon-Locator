<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Integrations</p>
            <h1>API keys</h1>
            <p class="page-head-sub">Issue and revoke credentials for the JSON API at <code>/api/v1</code>. The full key is shown only once, immediately after creation.</p>
        </div>
        <a class="btn btn-ghost" href="<?= url('/api/v1/health') ?>" target="_blank" rel="noopener"><?= icon('external') ?> Health check</a>
    </header>

    <?php if (!empty($newKey)): ?>
        <section class="panel api-key-reveal">
            <div class="panel-head">
                <div>
                    <h2>Copy your new key now</h2>
                    <p><?= e($newKeyName ?? 'API key') ?> — this is the only time the full key will be shown.</p>
                </div>
                <span class="badge badge-active"><?= icon('shield') ?> New key</span>
            </div>
            <div class="api-key-value">
                <input type="text" readonly value="<?= e($newKey) ?>" data-api-key-input aria-label="New API key">
                <button class="btn btn-primary" type="button" data-copy-key><?= icon('check') ?> Copy</button>
            </div>
            <p class="small-note">Send it as <code>Authorization: Bearer &lt;key&gt;</code> or <code>X-API-Key: &lt;key&gt;</code>. Store it somewhere safe — it cannot be retrieved again.</p>
        </section>
    <?php endif; ?>

    <div class="settings-layout">
        <section class="panel panel-table">
            <div class="panel-head">
                <div>
                    <h2>Issued keys</h2>
                    <p><?= count($keys) ?> key<?= count($keys) === 1 ? '' : 's' ?> issued. Revoked keys stay listed for audit purposes.</p>
                </div>
            </div>

            <?php if ($keys === []): ?>
                <div class="empty-state empty-state-sm">
                    <span class="empty-icon"><?= icon('shield') ?></span>
                    <h3>No API keys yet</h3>
                    <p>Create your first key using the form on the right.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Account</th>
                                <th>Scopes</th>
                                <th>Created</th>
                                <th>Expires</th>
                                <th>Last used</th>
                                <th>Status</th>
                                <th class="th-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($keys as $key): ?>
                                <?php
                                $scopes = array_filter(array_map('trim', explode(',', (string) $key['scopes'])));
                                $isRevoked = !empty($key['revoked_at']);
                                $isExpired = !$isRevoked && !empty($key['expires_at']) && strtotime((string) $key['expires_at']) < time();
                                ?>
                                <tr>
                                    <td>
                                        <div class="table-person">
                                            <span class="avatar avatar-sm"><?= icon('shield') ?></span>
                                            <div>
                                                <strong><?= e($key['name']) ?></strong>
                                                <span><code><?= e($key['key_prefix']) ?>…</code></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= e($key['user_name']) ?></strong>
                                        <span class="table-muted"><?= e($key['user_email']) ?> · <?= e(ucfirst($key['user_role'])) ?></span>
                                    </td>
                                    <td>
                                        <?php foreach ($scopes as $scope): ?>
                                            <span class="badge badge-kind"><?= e($scope) ?></span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td><span class="table-muted"><?= e(format_date($key['created_at'])) ?><br><?= e(time_ago($key['created_at'])) ?></span></td>
                                    <td>
                                        <?php if (empty($key['expires_at'])): ?>
                                            <span class="table-muted">Never</span>
                                        <?php else: ?>
                                            <span class="table-muted"><?= e(format_date($key['expires_at'])) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="table-muted"><?= $key['last_used_at'] ? e(time_ago($key['last_used_at'])) : 'Never' ?></span></td>
                                    <td>
                                        <?php if ($isRevoked): ?>
                                            <span class="badge badge-suspended">Revoked</span>
                                        <?php elseif ($isExpired): ?>
                                            <span class="badge badge-pending">Expired</span>
                                        <?php else: ?>
                                            <span class="badge badge-active">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <?php if (!$isRevoked): ?>
                                                <form method="post" action="<?= url('/admin/api-keys/' . (int) $key['id'] . '/revoke') ?>" data-confirm="Revoke this API key? Any client using it will immediately receive 401 responses.">
                                                    <?= csrf_field() ?>
                                                    <button class="btn btn-danger-ghost btn-xs" type="submit"><?= icon('trash') ?> Revoke</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="table-muted">—</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <aside class="form-aside">
            <form class="panel" method="post" action="<?= url('/admin/api-keys') ?>" data-loading>
                <?= csrf_field() ?>
                <div class="panel-head">
                    <div>
                        <h2>Create a key</h2>
                        <p>Keys are hashed before storage.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="key-user">Account</label>
                    <select id="key-user" name="user_id" required>
                        <option value="">Choose an account…</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?= (int) $owner['id'] ?>" <?= selected((int) ($values['user_id'] ?? 0), (int) $owner['id']) ?>>
                                <?= e($owner['name']) ?> · <?= e($owner['email']) ?> (<?= e($owner['role']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($error = field_error($errors, 'user_id')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>

                <div class="field">
                    <label for="key-name">Key name</label>
                    <input type="text" id="key-name" name="name" value="<?= e($values['name'] ?? '') ?>" maxlength="100" required placeholder="e.g. Website integration">
                    <?php if ($error = field_error($errors, 'name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>

                <fieldset class="field">
                    <legend>Scopes</legend>
                    <?php foreach ($scopes as $scope => $description): ?>
                        <label class="check-row">
                            <input type="checkbox" name="scopes[]" value="<?= e($scope) ?>" <?= in_array($scope, (array) ($values['scopes'] ?? []), true) ? 'checked' : '' ?>>
                            <span><strong><?= e($scope) ?></strong><small><?= e($description) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($error = field_error($errors, 'scopes')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </fieldset>

                <div class="field">
                    <label for="key-days">Expires after</label>
                    <select id="key-days" name="expires_days">
                        <option value="30" <?= selected((int) ($values['expires_days'] ?? 90), 30) ?>>30 days</option>
                        <option value="90" <?= selected((int) ($values['expires_days'] ?? 90), 90) ?>>90 days</option>
                        <option value="365" <?= selected((int) ($values['expires_days'] ?? 90), 365) ?>>1 year</option>
                        <option value="0" <?= selected((int) ($values['expires_days'] ?? 90), 0) ?>>Never expires</option>
                    </select>
                </div>

                <button class="btn btn-primary btn-block" type="submit"><?= icon('plus') ?> Create API key</button>
            </form>

            <div class="aside-card">
                <h3><?= icon('info') ?> Scope guide</h3>
                <ul class="aside-list">
                    <?php foreach ($scopes as $scope => $description): ?>
                        <li><strong><?= e($scope) ?></strong> — <?= e($description) ?>.</li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>
</div>
