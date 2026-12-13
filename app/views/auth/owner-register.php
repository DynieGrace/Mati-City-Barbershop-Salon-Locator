<div class="auth-form-wrap">
    <div class="auth-form-head">
        <p class="eyebrow">For business owners</p>
        <h2>Put your shop on the map</h2>
        <p>Join the Mati City Barbershop &amp; Salon Locator and let customers find your barbershop or salon. Every application is reviewed by a city administrator.</p>
    </div>

    <div class="notice notice-info">
        <?= icon('info') ?>
        <p><strong>Approval required.</strong> Your owner account and each shop listing must be verified before appearing in the public directory and map.</p>
    </div>

    <form method="post" action="<?= url('/list-your-shop') ?>" class="form-stack" data-loading>
        <?= csrf_field() ?>

        <div class="field">
            <label for="owner_name">Owner's full name</label>
            <input type="text" id="owner_name" name="owner_name" value="<?= e($values['owner_name'] ?? '') ?>" autocomplete="name" required class="<?= invalid_class($errors, 'owner_name') ?>" placeholder="Maria Santos">
            <?php if ($error = field_error($errors, 'owner_name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" autocomplete="email" required class="<?= invalid_class($errors, 'email') ?>" placeholder="owner@example.com">
                <?php if ($error = field_error($errors, 'email')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="contact_number">Contact number</label>
                <input type="tel" id="contact_number" name="contact_number" value="<?= e($values['contact_number'] ?? '') ?>" autocomplete="tel" required class="<?= invalid_class($errors, 'contact_number') ?>" placeholder="0917 000 0000">
                <?php if ($error = field_error($errors, 'contact_number')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="business_permit">Business permit number <span class="optional">optional</span></label>
            <input type="text" id="business_permit" name="business_permit" value="<?= e($values['business_permit'] ?? '') ?>" class="<?= invalid_class($errors, 'business_permit') ?>" placeholder="e.g. MATI-BP-2026-0112">
            <p class="field-hint">You can add this later from your dashboard if it is still being processed.</p>
            <?php if ($error = field_error($errors, 'business_permit')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="password">Password</label>
                <div class="input-icon input-icon-action">
                    <input type="password" id="password" name="password" autocomplete="new-password" required class="<?= invalid_class($errors, 'password') ?>" placeholder="At least 8 characters">
                    <button type="button" class="input-action" data-toggle-password="password" aria-label="Show password"><?= icon('eye') ?></button>
                </div>
                <?php if ($error = field_error($errors, 'password')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required class="<?= invalid_class($errors, 'password_confirmation') ?>" placeholder="Repeat password">
                <?php if ($error = field_error($errors, 'password_confirmation')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
        </div>

        <label class="check-field">
            <input type="checkbox" name="terms" value="1" <?= checked($values['terms'] ?? '') ?> required>
            <span>I confirm that the information I provide is accurate and that I am authorised to manage this business.</span>
        </label>
        <?php if ($error = field_error($errors, 'terms')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>

        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('store') ?> Create owner account</button>
    </form>

    <div class="auth-alt">
        <p>Already registered? <a href="<?= url('/login') ?>">Sign in to your dashboard</a></p>
        <p>Just looking for a shop? <a href="<?= url('/register') ?>">Create a customer account</a></p>
    </div>
</div>
