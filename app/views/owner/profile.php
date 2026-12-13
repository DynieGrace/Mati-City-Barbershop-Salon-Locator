<div class="dashboard-page">
    <header class="page-head">
        <div>
            <p class="eyebrow">Account settings</p>
            <h1>Your owner profile</h1>
            <p class="page-head-sub">Keep your contact details current — administrators use them during verification.</p>
        </div>
        <div class="page-head-actions">
            <?= status_badge($owner['approval_status']) ?>
        </div>
    </header>

    <?php if ($owner['approval_status'] === 'rejected'): ?>
        <div class="notice notice-error">
            <?= icon('alert') ?>
            <p><strong>Owner application rejected.</strong> <?= e($owner['admin_notes'] ?: 'Contact the administrator for details.') ?></p>
        </div>
    <?php endif; ?>

    <div class="settings-layout">
        <form class="panel settings-form" method="post" action="<?= url('/owner/profile') ?>" data-loading>
            <?= csrf_field() ?>
            <div class="panel-head">
                <div><h2>Business &amp; contact details</h2><p>This information helps the admin verify your account.</p></div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($values['name'] ?? '') ?>" maxlength="100" required class="<?= invalid_class($errors, 'name') ?>">
                    <?php if ($error = field_error($errors, 'name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" value="<?= e($user['email']) ?>" disabled>
                    <p class="field-hint">Contact the administrator to change your sign-in email.</p>
                </div>
                <div class="field">
                    <label for="phone">Personal phone <span class="optional">optional</span></label>
                    <input type="tel" id="phone" name="phone" value="<?= e($values['phone'] ?? '') ?>" maxlength="30" class="<?= invalid_class($errors, 'phone') ?>">
                    <?php if ($error = field_error($errors, 'phone')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="contact_number">Business contact number</label>
                    <input type="tel" id="contact_number" name="contact_number" value="<?= e($values['contact_number'] ?? '') ?>" maxlength="30" required class="<?= invalid_class($errors, 'contact_number') ?>">
                    <?php if ($error = field_error($errors, 'contact_number')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field form-col-2">
                    <label for="business_permit">Business permit number <span class="optional">optional</span></label>
                    <input type="text" id="business_permit" name="business_permit" value="<?= e($values['business_permit'] ?? '') ?>" maxlength="80" class="<?= invalid_class($errors, 'business_permit') ?>">
                    <?php if ($error = field_error($errors, 'business_permit')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="panel-divider"></div>

            <div class="panel-head">
                <div><h2>Change password</h2><p>Leave these fields blank to keep your current password.</p></div>
            </div>

            <div class="form-grid">
                <div class="field form-col-2">
                    <label for="current_password">Current password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="<?= invalid_class($errors, 'current_password') ?>">
                    <?php if ($error = field_error($errors, 'current_password')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="new_password">New password</label>
                    <input type="password" id="new_password" name="new_password" autocomplete="new-password" class="<?= invalid_class($errors, 'new_password') ?>">
                    <?php if ($error = field_error($errors, 'new_password')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="new_password_confirmation">Confirm new password</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" autocomplete="new-password" class="<?= invalid_class($errors, 'new_password_confirmation') ?>">
                    <?php if ($error = field_error($errors, 'new_password_confirmation')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="form-actions form-actions-left">
                <button class="btn btn-primary" type="submit"><?= icon('check') ?> Save changes</button>
            </div>
        </form>

        <aside class="form-aside">
            <div class="aside-card">
                <h3><?= icon('shield') ?> Account status</h3>
                <dl class="detail-list detail-list-compact">
                    <div><dt>Owner status</dt><dd><?= status_badge($owner['approval_status']) ?></dd></div>
                    <div><dt>Member since</dt><dd><?= e(format_date($owner['created_at'])) ?></dd></div>
                    <div><dt>Business permit</dt><dd><?= e($owner['business_permit'] ?: 'Not provided') ?></dd></div>
                </dl>
            </div>
            <div class="aside-card">
                <h3><?= icon('info') ?> Need to change your email?</h3>
                <p>For security, email changes require administrator assistance. Contact the city administrator with proof of ownership.</p>
            </div>
        </aside>
    </div>
</div>
