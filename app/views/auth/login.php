<div class="auth-form-wrap auth-form-narrow">
    <div class="auth-form-head">
        <p class="eyebrow">Welcome back</p>
        <h2>Sign in to Mati City Barbershop &amp; Salon Locator</h2>
        <p>Access your account, manage a shop, or pick up where you left off.</p>
    </div>

    <form method="post" action="<?= url('/login') ?>" class="form-stack" data-loading>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($values['next'] ?? '') ?>">

        <div class="field">
            <label for="email">Email address</label>
            <div class="input-icon">
                <?= icon('mail') ?>
                <input type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" autocomplete="email" required autofocus class="<?= invalid_class($errors, 'email') ?>" placeholder="you@example.com">
            </div>
            <?php if ($error = field_error($errors, 'email')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <div class="input-icon input-icon-action">
                <?= icon('shield') ?>
                <input type="password" id="password" name="password" autocomplete="current-password" required class="<?= invalid_class($errors, 'password') ?>" placeholder="Enter your password">
                <button type="button" class="input-action" data-toggle-password="password" aria-label="Show password"><?= icon('eye') ?></button>
            </div>
            <?php if ($error = field_error($errors, 'password')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>

        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('arrow-right') ?> Sign in</button>
    </form>

    <div class="auth-alt">
        <p>New to the Mati City Barbershop &amp; Salon Locator? <a href="<?= url('/register') ?>">Create a customer account</a></p>
        <p>Own a barbershop or salon? <a href="<?= url('/list-your-shop') ?>">Register your business</a></p>
    </div>

    <details class="demo-box">
        <summary><?= icon('info') ?> Demo accounts for testing</summary>
        <div class="demo-list">
            <div><span>Administrator</span><code>admin@matilocator.test</code><code>Admin@123</code></div>
            <div><span>Shop owner</span><code>owner@matilocator.test</code><code>Owner@123</code></div>
            <div><span>Customer</span><code>customer@matilocator.test</code><code>Customer@123</code></div>
            <div><span>Pending owner</span><code>pending@matilocator.test</code><code>Owner@123</code></div>
        </div>
    </details>
</div>
