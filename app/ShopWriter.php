<?php
declare(strict_types=1);

namespace App;

/**
 * Structural design pattern: Facade / service layer.
 *
 * Shop writes involve a shop row plus a location row and, sometimes, photo
 * files. HTML forms and the JSON API both call this facade instead of repeating
 * those transactions in controllers.
 */
final class ShopWriter
{
    public static function create(
        array $input,
        int $ownerId,
        string $status = 'pending',
        ?int $approvedBy = null,
        string $rejection = ''
    ): int {
        $row = ShopInput::toRow($input);
        $status = in_array($status, ['pending', 'approved', 'rejected', 'archived'], true) ? $status : 'pending';
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO shops
                    (owner_id, category_id, name, slug, address, barangay, contact_number, email, description,
                     operating_hours, chairs, stations, capacity, price_range, status, rejection_reason,
                     is_featured, approved_by, approved_at, created_at, updated_at)
                 VALUES
                    (:owner_id, :category_id, :name, :slug, :address, :barangay, :contact, :email, :description,
                     :hours, :chairs, :stations, :capacity, :price_range, :status, :rejection,
                     :featured, :approved_by, :approved_at, :created, :updated)'
            );
            $stmt->execute([
                ':owner_id'    => $ownerId,
                ':category_id' => $row['category_id'],
                ':name'        => $row['name'],
                ':slug'        => unique_slug('shops', $row['name']),
                ':address'     => $row['address'],
                ':barangay'    => $row['barangay'],
                ':contact'     => $row['contact_number'],
                ':email'       => $row['email'],
                ':description' => $row['description'],
                ':hours'       => $row['operating_hours'],
                ':chairs'      => $row['chairs'],
                ':stations'    => $row['stations'],
                ':capacity'    => $row['capacity'],
                ':price_range' => $row['price_range'],
                ':status'      => $status,
                ':rejection'   => $status === 'rejected' && $rejection !== '' ? mb_substr($rejection, 0, 500) : null,
                ':featured'    => (int) $input['is_featured'],
                ':approved_by' => $status === 'approved' ? $approvedBy : null,
                ':approved_at' => $status === 'approved' ? now_utc() : null,
                ':created'     => now_utc(),
                ':updated'     => now_utc(),
            ]);
            $shopId = (int) $pdo->lastInsertId();
            self::upsertLocation($shopId, $row);

            $pdo->commit();
            return $shopId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param bool $admin When true, owner_id/status/is_featured are accepted.
     *                    When false, the shop is sent back for re-verification.
     */
    public static function update(
        int $shopId,
        array $input,
        bool $admin,
        ?int $adminId = null,
        ?int $ownerId = null,
        string $rejection = ''
    ): void {
        $row = ShopInput::toRow($input);
        $pdo = db();

        try {
            $pdo->beginTransaction();

            if ($admin) {
                $status = in_array($input['status'], ['pending', 'approved', 'rejected', 'archived'], true)
                    ? $input['status']
                    : 'pending';
                $stmt = $pdo->prepare(
                    'UPDATE shops SET owner_id = :owner_id, category_id = :category_id, name = :name,
                            address = :address, barangay = :barangay, contact_number = :contact, email = :email,
                            description = :description, operating_hours = :hours, chairs = :chairs,
                            stations = :stations, capacity = :capacity, price_range = :price_range,
                            status = :status, rejection_reason = :rejection, is_featured = :featured,
                            approved_by = :approved_by, approved_at = :approved_at, updated_at = :updated
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':owner_id'   => (int) $input['owner_id'],
                    ':category_id'=> $row['category_id'],
                    ':name'       => $row['name'],
                    ':address'    => $row['address'],
                    ':barangay'   => $row['barangay'],
                    ':contact'    => $row['contact_number'],
                    ':email'      => $row['email'],
                    ':description'=> $row['description'],
                    ':hours'      => $row['operating_hours'],
                    ':chairs'     => $row['chairs'],
                    ':stations'   => $row['stations'],
                    ':capacity'   => $row['capacity'],
                    ':price_range'=> $row['price_range'],
                    ':status'     => $status,
                    ':rejection'  => $status === 'rejected' && $rejection !== '' ? mb_substr($rejection, 0, 500) : null,
                    ':featured'   => (int) $input['is_featured'],
                    ':approved_by'=> $status === 'approved' ? $adminId : null,
                    ':approved_at'=> $status === 'approved' ? now_utc() : null,
                    ':updated'    => now_utc(),
                    ':id'         => $shopId,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE shops SET category_id = :category_id, name = :name, address = :address,
                            barangay = :barangay, contact_number = :contact, email = :email,
                            description = :description, operating_hours = :hours, chairs = :chairs,
                            stations = :stations, capacity = :capacity, price_range = :price_range,
                            status = 'pending', rejection_reason = NULL, is_featured = 0,
                            approved_by = NULL, approved_at = NULL, updated_at = :updated
                     WHERE id = :id AND owner_id = :owner_id"
                );
                $stmt->execute([
                    ':category_id' => $row['category_id'],
                    ':name'        => $row['name'],
                    ':address'     => $row['address'],
                    ':barangay'    => $row['barangay'],
                    ':contact'     => $row['contact_number'],
                    ':email'       => $row['email'],
                    ':description' => $row['description'],
                    ':hours'       => $row['operating_hours'],
                    ':chairs'      => $row['chairs'],
                    ':stations'    => $row['stations'],
                    ':capacity'    => $row['capacity'],
                    ':price_range' => $row['price_range'],
                    ':updated'     => now_utc(),
                    ':id'          => $shopId,
                    ':owner_id'    => (int) $ownerId,
                ]);
            }

            self::upsertLocation($shopId, $row);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function delete(array $shop): void
    {
        $photos = ShopRepository::photos((int) $shop['id']);
        $stmt = db()->prepare('DELETE FROM shops WHERE id = :id');
        $stmt->execute([':id' => (int) $shop['id']]);

        foreach ($photos as $photo) {
            delete_photo_file($photo['file_path']);
        }
    }

    private static function upsertLocation(int $shopId, array $row): void
    {
        $stmt = db()->prepare(
            'INSERT INTO shop_locations (shop_id, latitude, longitude, landmark, created_at, updated_at)
             VALUES (:shop_id, :lat, :lng, :landmark, :created, :updated)
             ON CONFLICT(shop_id) DO UPDATE SET
                latitude = excluded.latitude,
                longitude = excluded.longitude,
                landmark = excluded.landmark,
                updated_at = excluded.updated_at'
        );
        $stmt->execute([
            ':shop_id'  => $shopId,
            ':lat'      => $row['latitude'],
            ':lng'      => $row['longitude'],
            ':landmark' => $row['landmark'],
            ':created'  => now_utc(),
            ':updated'  => now_utc(),
        ]);
    }
}
