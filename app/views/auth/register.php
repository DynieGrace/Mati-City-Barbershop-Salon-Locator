<div class="auth-form-wrap">
    <div class="auth-form-head">
        <p class="eyebrow">Customer account</p>
        <h2>Create your account</h2>
        <p>Save your favourite shops and share reviews with the Mati community.</p>
    </div>

    <form method="post" action="<?= url('/register') ?>" class="form-stack" data-loading>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= e($values['name'] ?? '') ?>" autocomplete="name" required class="<?= invalid_class($errors, 'name') ?>" placeholder="Juan Dela Cruz">
            <?php if ($error = field_error($errors, 'name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>

        <div class="form-row">
            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" autocomplete="email" required class="<?= invalid_class($errors, 'email') ?>" placeholder="you@example.com">
                <?php if ($error = field_error($errors, 'email')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone">Mobile number <span class="optional">optional</span></label>
                <input type="tel" id="phone" name="phone" value="<?= e($values['phone'] ?? '') ?>" autocomplete="tel" class="<?= invalid_class($errors, 'phone') ?>" placeholder="0917 000 0000">
                <?php if ($error = field_error($errors, 'phone')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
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
            <span>I agree to keep reviews honest and to follow the community guidelines.</span>
        </label>
        <?php if ($error = field_error($errors, 'terms')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>

        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('user') ?> Create account</button>
    </form>

    <div class="auth-alt">
        <p>Already have an account? <a href="<?= url('/login') ?>">Sign in</a></p>
        <p>Listing a business? <a href="<?= url('/list-your-shop') ?>">Register as a shop owner</a></p>
    </div>
</div>
