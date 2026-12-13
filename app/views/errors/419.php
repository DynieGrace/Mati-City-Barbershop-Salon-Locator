<section class="error-page">
    <div class="container error-inner">
        <p class="error-code">419</p>
        <h1>Your session expired</h1>
        <p class="error-message">For your security, this form can no longer be submitted. Please go back, refresh the page and try again.</p>
        <div class="error-actions">
            <button class="btn btn-primary" type="button" onclick="history.back()"><?= icon('chevron-left') ?> Go back</button>
            <a class="btn btn-outline" href="<?= url('/') ?>">Home</a>
        </div>
    </div>
</section>
