<?php
declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\ShopRepository;

/**
 * Shared service/photo management actions for owners and admins.
 * The current user must be able to manage the parent shop.
 */
trait ShopAssetActions
{
    private static function assetShop(string $id): array
    {
        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        if (!can_manage_shop($shop)) {
            abort(403, 'You cannot manage this shop.');
        }
        return $shop;
    }

    private static function manageUrl(array $shop, string $tab): string
    {
        $prefix = is_admin() ? '/admin/shops/' : '/owner/shops/';
        return $prefix . (int) $shop['id'] . '/edit?tab=' . $tab;
    }

    public static function storeService(string $shopId): void
    {
        require_csrf();
        $shop = self::assetShop($shopId);

        $values = [
            'name'             => (string) post('name'),
            'description'      => (string) post('description'),
            'price'            => (string) post('price'),
            'duration_minutes' => (string) post('duration_minutes'),
        ];
        $errors = self::validateService($values);

        if ($errors !== []) {
            flash('error', reset($errors));
            redirect(self::manageUrl($shop, 'services'));
        }

        $stmt = db()->prepare(
            'INSERT INTO services (shop_id, name, description, price, duration_minutes, is_active, created_at)
             VALUES (:shop_id, :name, :description, :price, :duration, 1, :created)'
        );
        $stmt->execute([
            ':shop_id'     => (int) $shop['id'],
            ':name'        => $values['name'],
            ':description' => $values['description'] !== '' ? $values['description'] : null,
            ':price'       => (float) $values['price'],
            ':duration'    => $values['duration_minutes'] !== '' ? (int) $values['duration_minutes'] : null,
            ':created'     => now_utc(),
        ]);

        flash('success', 'Service added to your menu.');
        redirect(self::manageUrl($shop, 'services'));
    }

    public static function updateService(string $serviceId): void
    {
        require_csrf();
        [$service, $shop] = self::findService($serviceId);

        $values = [
            'name'             => (string) post('name'),
            'description'      => (string) post('description'),
            'price'            => (string) post('price'),
            'duration_minutes' => (string) post('duration_minutes'),
        ];
        $errors = self::validateService($values);
        if ($errors !== []) {
            flash('error', reset($errors));
            redirect(self::manageUrl($shop, 'services'));
        }

        $stmt = db()->prepare(
            'UPDATE services SET name = :name, description = :description, price = :price,
                    duration_minutes = :duration, is_active = :active
             WHERE id = :id AND shop_id = :shop_id'
        );
        $stmt->execute([
            ':name'        => $values['name'],
            ':description' => $values['description'] !== '' ? $values['description'] : null,
            ':price'       => (float) $values['price'],
            ':duration'    => $values['duration_minutes'] !== '' ? (int) $values['duration_minutes'] : null,
            ':active'      => isset($_POST['is_active']) ? 1 : 0,
            ':id'          => (int) $service['id'],
            ':shop_id'     => (int) $shop['id'],
        ]);

        flash('success', 'Service updated.');
        redirect(self::manageUrl($shop, 'services'));
    }

    public static function deleteService(string $serviceId): void
    {
        require_csrf();
        [$service, $shop] = self::findService($serviceId);

        $stmt = db()->prepare('DELETE FROM services WHERE id = :id AND shop_id = :shop_id');
        $stmt->execute([':id' => (int) $service['id'], ':shop_id' => (int) $shop['id']]);

        flash('success', 'Service removed.');
        redirect(self::manageUrl($shop, 'services'));
    }

    private static function validateService(array $values): array
    {
        $errors = [];
        if (mb_strlen(trim($values['name'])) < 2 || mb_strlen(trim($values['name'])) > 100) {
            $errors['name'] = 'Service names must be 2–100 characters.';
        }
        if (!is_numeric($values['price']) || (float) $values['price'] < 0 || (float) $values['price'] > 100000) {
            $errors['price'] = 'Enter a valid price (0 – 100,000).';
        }
        if ($values['duration_minutes'] !== '') {
            if (!preg_match('/^\d+$/', $values['duration_minutes']) || (int) $values['duration_minutes'] < 1 || (int) $values['duration_minutes'] > 600) {
                $errors['duration_minutes'] = 'Duration must be between 1 and 600 minutes.';
            }
        }
        if (mb_strlen($values['description']) > 400) {
            $errors['description'] = 'Keep service descriptions under 400 characters.';
        }
        return $errors;
    }

    private static function findService(string $id): array
    {
        $stmt = db()->prepare('SELECT * FROM services WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $id]);
        $service = $stmt->fetch();
        if (!$service) {
            abort(404, 'Service not found.');
        }
        $shop = self::assetShop((string) $service['shop_id']);
        return [$service, $shop];
    }

    public static function uploadPhotos(string $shopId): void
    {
        require_csrf();
        $shop = self::assetShop($shopId);

        $files = $_FILES['photos'] ?? null;
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            flash('error', 'Choose at least one photo to upload.');
            redirect(self::manageUrl($shop, 'photos'));
        }

        $stmt = db()->prepare('SELECT COUNT(*) FROM shop_photos WHERE shop_id = :id');
        $stmt->execute([':id' => (int) $shop['id']]);
        $existing = (int) $stmt->fetchColumn();

        $incoming = count($files['name']);
        if ($incoming === 0) {
            flash('error', 'Choose at least one photo to upload.');
            redirect(self::manageUrl($shop, 'photos'));
        }
        if ($incoming > 8) {
            flash('error', 'Upload up to 8 photos at a time.');
            redirect(self::manageUrl($shop, 'photos'));
        }
        if ($existing + $incoming > 16) {
            flash('error', 'A shop can have up to 16 gallery photos. Remove some first.');
            redirect(self::manageUrl($shop, 'photos'));
        }

        $caption = mb_substr((string) post('caption'), 0, 150);
        $orderStmt = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM shop_photos WHERE shop_id = :id');
        $orderStmt->execute([':id' => (int) $shop['id']]);
        $order = (int) $orderStmt->fetchColumn() + 1;

        $uploaded = 0;
        $failures = [];

        for ($i = 0; $i < $incoming; $i++) {
            $file = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $path = store_photo($file);
            } catch (\Throwable $e) {
                $failures[] = $e->getMessage();
                continue;
            }

            $isCover = ($existing === 0 && $uploaded === 0) ? 1 : 0;
            $stmt = db()->prepare(
                'INSERT INTO shop_photos (shop_id, file_path, caption, is_cover, sort_order, created_at)
                 VALUES (:shop_id, :path, :caption, :cover, :sort, :created)'
            );
            $stmt->execute([
                ':shop_id' => (int) $shop['id'],
                ':path'    => $path,
                ':caption' => $caption !== '' ? $caption : ($shop['name'] . ' gallery photo'),
                ':cover'   => $isCover,
                ':sort'    => $order++,
                ':created' => now_utc(),
            ]);
            $uploaded++;
        }

        if ($uploaded > 0) {
            flash('success', $uploaded . ' photo' . ($uploaded === 1 ? '' : 's') . ' uploaded.');
        }
        foreach ($failures as $failure) {
            flash('error', $failure);
        }
        redirect(self::manageUrl($shop, 'photos'));
    }

    public static function updatePhotoCaption(string $photoId): void
    {
        require_csrf();
        $photo = self::findPhoto($photoId);
        $shop = self::assetShop((string) $photo['shop_id']);

        $caption = mb_substr((string) post('caption'), 0, 150);
        $stmt = db()->prepare('UPDATE shop_photos SET caption = :caption WHERE id = :id');
        $stmt->execute([':caption' => $caption !== '' ? $caption : null, ':id' => (int) $photo['id']]);

        flash('success', 'Photo caption updated.');
        redirect(self::manageUrl($shop, 'photos'));
    }

    public static function setCoverPhoto(string $photoId): void
    {
        require_csrf();
        $photo = self::findPhoto($photoId);
        $shop = self::assetShop((string) $photo['shop_id']);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE shop_photos SET is_cover = 0 WHERE shop_id = :shop_id');
            $stmt->execute([':shop_id' => (int) $shop['id']]);
            $stmt = $pdo->prepare('UPDATE shop_photos SET is_cover = 1 WHERE id = :id');
            $stmt->execute([':id' => (int) $photo['id']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Cover photo update failed: ' . $e->getMessage());
            flash('error', 'Could not update the cover photo.');
        }

        flash('success', 'Cover photo updated.');
        redirect(self::manageUrl($shop, 'photos'));
    }

    public static function deletePhoto(string $photoId): void
    {
        require_csrf();
        $photo = self::findPhoto($photoId);
        $shop = self::assetShop((string) $photo['shop_id']);

        $stmt = db()->prepare('DELETE FROM shop_photos WHERE id = :id');
        $stmt->execute([':id' => (int) $photo['id']]);
        delete_photo_file($photo['file_path']);

        if ((int) $photo['is_cover'] === 1) {
            $stmt = db()->prepare('SELECT id FROM shop_photos WHERE shop_id = :shop_id ORDER BY sort_order ASC, id ASC LIMIT 1');
            $stmt->execute([':shop_id' => (int) $shop['id']]);
            $next = $stmt->fetchColumn();
            if ($next) {
                $stmt = db()->prepare('UPDATE shop_photos SET is_cover = 1 WHERE id = :id');
                $stmt->execute([':id' => (int) $next]);
            }
        }

        flash('success', 'Photo deleted.');
        redirect(self::manageUrl($shop, 'photos'));
    }

    private static function findPhoto(string $id): array
    {
        $stmt = db()->prepare('SELECT * FROM shop_photos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $id]);
        $photo = $stmt->fetch();
        if (!$photo) {
            abort(404, 'Photo not found.');
        }
        return $photo;
    }
}
