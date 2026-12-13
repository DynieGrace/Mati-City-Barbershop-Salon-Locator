<?php
/** @var array $photos */
/** @var string $actionBase */
$rootBase = preg_replace('#/shops/\d+$#', '', $actionBase);
?>
<div class="manage-panel">
    <div class="panel-head">
        <div>
            <h2>Photo gallery</h2>
            <p>Upload up to 16 photos. The cover photo is used on directory cards and map popups.</p>
        </div>
        <span class="panel-count"><?= count($photos) ?> / 16</span>
    </div>

    <form class="upload-box" method="post" action="<?= url($actionBase . '/photos') ?>" enctype="multipart/form-data" data-loading>
        <?= csrf_field() ?>
        <div class="upload-icon"><?= icon('camera') ?></div>
        <div class="upload-copy">
            <strong>Add shop photos</strong>
            <p>JPG, PNG or WebP · up to 5 MB each · max 8 at a time</p>
        </div>
        <div class="upload-fields">
            <label class="file-input">
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-file-input>
                <span data-file-label>Choose images</span>
            </label>
            <input type="text" name="caption" maxlength="150" placeholder="Caption (optional)">
            <button class="btn btn-primary" type="submit"><?= icon('image') ?> Upload photos</button>
        </div>
    </form>

    <?php if ($photos === []): ?>
        <div class="empty-state empty-state-sm">
            <span class="empty-icon"><?= icon('image') ?></span>
            <h3>No photos uploaded</h3>
            <p>Add a storefront shot, your chairs and stations, or photos of finished work to make your listing stand out.</p>
        </div>
    <?php else: ?>
        <div class="photo-manage-grid">
            <?php foreach ($photos as $photo): ?>
                <div class="photo-manage-card">
                    <div class="photo-manage-media">
                        <img src="<?= e(photo_url($photo['file_path'])) ?>" alt="<?= e($photo['caption'] ?? 'Shop photo') ?>" loading="lazy">
                        <?php if ((int) $photo['is_cover'] === 1): ?>
                            <span class="cover-badge"><?= icon('star') ?> Cover</span>
                        <?php endif; ?>
                    </div>
                    <form class="photo-caption-form" method="post" action="<?= url($rootBase . '/photos/' . (int) $photo['id']) ?>">
                        <?= csrf_field() ?>
                        <input type="text" name="caption" value="<?= e($photo['caption']) ?>" maxlength="150" placeholder="Photo caption">
                        <button type="submit" class="icon-btn" aria-label="Save caption" title="Save caption"><?= icon('check') ?></button>
                    </form>
                    <div class="photo-actions">
                        <?php if ((int) $photo['is_cover'] !== 1): ?>
                            <form method="post" action="<?= url($rootBase . '/photos/' . (int) $photo['id'] . '/cover') ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-ghost btn-xs" type="submit"><?= icon('star') ?> Make cover</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= url($rootBase . '/photos/' . (int) $photo['id'] . '/delete') ?>" data-confirm="Delete this photo? This cannot be undone.">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger-ghost btn-xs" type="submit"><?= icon('trash') ?> Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
