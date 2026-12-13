<section class="error-page">
    <div class="container error-inner">
        <p class="error-code"><?= e((string) ($code ?? 404)) ?></p>
        <h1><?= e($pageTitle ?? 'Something went wrong') ?></h1>
        <p class="error-message"><?= e($message ?: 'The page you requested is not available.') ?></p>
        <div class="error-actions">
            <a class="btn btn-primary" href="<?= url('/') ?>"><?= icon('arrow-right') ?> Back to home</a>
            <a class="btn btn-outline" href="<?= url('/shops') ?>">Browse shops</a>
        </div>
    </div>
</section>
