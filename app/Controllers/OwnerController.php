<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Concerns\ShopAssetActions;
use App\ShopInput;
use App\ShopRepository;

final class OwnerController
{
    use ShopAssetActions;

    public static function dashboard(): void
    {
        $owner = require_owner_account();
        $shops = ShopRepository::ownerShops((int) $owner['id']);

        $approved = count(array_filter($shops, static fn (array $s): bool => $s['status'] === 'approved'));
        $pending = count(array_filter($shops, static fn (array $s): bool => $s['status'] === 'pending'));

        $stmt = db()->prepare(
            "SELECT ROUND(AVG(rt.stars), 1) AS avg_rating, COUNT(rt.id) AS review_count
             FROM ratings rt
             JOIN reviews rv ON rv.id = rt.review_id
             JOIN shops s ON s.id = rt.shop_id
             WHERE s.owner_id = :owner_id AND rv.status = 'published'"
        );
        $stmt->execute([':owner_id' => (int) $owner['id']]);
        $rating = $stmt->fetch() ?: ['avg_rating' => 0, 'review_count' => 0];

        $stmt = db()->prepare(
            "SELECT rv.*, rt.stars, s.name AS shop_name, s.id AS shop_id, u.name AS user_name
             FROM reviews rv
             JOIN shops s ON s.id = rv.shop_id
             JOIN users u ON u.id = rv.user_id
             LEFT JOIN ratings rt ON rt.review_id = rv.id
             WHERE s.owner_id = :owner_id
             ORDER BY rv.created_at DESC LIMIT 5"
        );
        $stmt->execute([':owner_id' => (int) $owner['id']]);
        $recentReviews = $stmt->fetchAll();

        view('owner/dashboard', [
            'pageTitle'     => 'Owner Dashboard — ' . config('name'),
            'bodyClass'     => 'page-dashboard',
            'activeNav'     => 'overview',
            'owner'         => $owner,
            'shops'         => $shops,
            'approvedCount' => $approved,
            'pendingCount'  => $pending,
            'rating'        => $rating,
            'recentReviews' => $recentReviews,
        ], 'dashboard');
    }

    public static function createShop(): void
    {
        $owner = require_owner_account();
        $user = current_user();

        $values = [
            'name'           => '',
            'category_id'    => 0,
            'description'    => '',
            'contact_number' => $owner['contact_number'],
            'email'          => $user['email'],
            'address'        => '',
            'barangay'       => '',
            'landmark'       => '',
            'latitude'       => (string) config('center.lat'),
            'longitude'      => (string) config('center.lng'),
            'chairs'         => '1',
            'stations'       => '0',
            'capacity'       => '10',
            'price_range'    => '₱₱',
            'hours'          => default_hours(),
            'status'         => 'pending',
            'is_featured'    => 0,
            'owner_id'       => (int) $owner['id'],
        ];

        view('owner/shop-form', [
            'pageTitle'  => 'Add a shop — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'shops',
            'owner'      => $owner,
            'shop'       => null,
            'values'     => $values,
            'errors'     => [],
            'categories' => ShopRepository::categories(),
            'action'     => url('/owner/shops'),
        ], 'dashboard');
    }

    public static function storeShop(): void
    {
        $owner = require_owner_account();
        require_csrf();

        if ($owner['approval_status'] !== 'approved') {
            flash('info', 'Your owner account is still awaiting verification. Your listing will stay private until both your account and shop are approved.');
        }

        $input = ShopInput::fromRequest();
        $errors = ShopInput::validate($input);

        if ($errors !== []) {
            view('owner/shop-form', [
                'pageTitle'  => 'Add a shop — ' . config('name'),
                'bodyClass'  => 'page-dashboard',
                'activeNav'  => 'shops',
                'owner'      => $owner,
                'shop'       => null,
                'values'     => $input,
                'errors'     => $errors,
                'categories' => ShopRepository::categories(),
                'action'     => url('/owner/shops'),
            ], 'dashboard');
            return;
        }

        $row = ShopInput::toRow($input);
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO shops
                    (owner_id, category_id, name, slug, address, barangay, contact_number, email, description,
                     operating_hours, chairs, stations, capacity, price_range, status, is_featured, created_at, updated_at)
                 VALUES
                    (:owner_id, :category_id, :name, :slug, :address, :barangay, :contact, :email, :description,
                     :hours, :chairs, :stations, :capacity, :price_range, :status, :featured, :created, :updated)'
            );
            $stmt->execute([
                ':owner_id'    => (int) $owner['id'],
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
                ':status'      => 'pending',
                ':featured'    => 0,
                ':created'     => now_utc(),
                ':updated'     => now_utc(),
            ]);
            $shopId = (int) $pdo->lastInsertId();

            self::upsertLocation($shopId, $row);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Shop create failed: ' . $e->getMessage());
            flash('error', 'The shop could not be saved. Please try again.');
            redirect('/owner/shops/new');
        }

        flash('success', 'Shop created. Add your services and photos, then submit it for admin approval.');
        redirect('/owner/shops/' . $shopId . '/edit?tab=services');
    }

    public static function editShop(string $id): void
    {
        $owner = require_owner_account();
        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        if (!can_manage_shop($shop)) {
            abort(403, 'You cannot manage this shop.');
        }

        $tab = (string) query('tab', 'details');
        if (!in_array($tab, ['details', 'services', 'photos', 'reviews'], true)) {
            $tab = 'details';
        }

        view('owner/shop-manage', [
            'pageTitle'  => $shop['name'] . ' — Manage — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'shops',
            'owner'      => $owner,
            'shop'       => $shop,
            'photos'     => ShopRepository::photos((int) $shop['id']),
            'services'   => ShopRepository::services((int) $shop['id']),
            'reviews'    => ShopRepository::reviews((int) $shop['id'], false),
            'breakdown'  => ShopRepository::ratingBreakdown((int) $shop['id']),
            'categories' => ShopRepository::categories(),
            'tab'        => $tab,
            'actionBase' => '/owner/shops/' . (int) $shop['id'],
            'isAdmin'    => false,
            'ownerMode'  => true,
        ], 'dashboard');
    }

    public static function updateShop(string $id): void
    {
        $owner = require_owner_account();
        require_csrf();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        if (!can_manage_shop($shop)) {
            abort(403, 'You cannot manage this shop.');
        }

        $input = ShopInput::fromRequest();
        $input['owner_id'] = (int) $owner['id'];
        $errors = ShopInput::validate($input);

        if ($errors !== []) {
            $tab = 'details';
            view('owner/shop-manage', [
                'pageTitle'  => $shop['name'] . ' — Manage — ' . config('name'),
                'bodyClass'  => 'page-dashboard',
                'activeNav'  => 'shops',
                'owner'      => $owner,
                'shop'       => array_merge($shop, ['operating_hours' => json_encode($input['hours'])]),
                'values'     => $input,
                'errors'     => $errors,
                'photos'     => ShopRepository::photos((int) $shop['id']),
                'services'   => ShopRepository::services((int) $shop['id']),
                'reviews'    => ShopRepository::reviews((int) $shop['id'], false),
                'breakdown'  => ShopRepository::ratingBreakdown((int) $shop['id']),
                'categories' => ShopRepository::categories(),
                'tab'        => $tab,
                'actionBase' => '/owner/shops/' . (int) $shop['id'],
                'isAdmin'    => false,
                'ownerMode'  => true,
            ], 'dashboard');
            return;
        }

        $row = ShopInput::toRow($input);
        $wasApproved = $shop['status'] === 'approved';
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "UPDATE shops SET category_id = :category_id, name = :name, address = :address, barangay = :barangay,
                        contact_number = :contact, email = :email, description = :description,
                        operating_hours = :hours, chairs = :chairs, stations = :stations, capacity = :capacity,
                        price_range = :price_range, status = 'pending', rejection_reason = NULL, updated_at = :updated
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
                ':id'          => (int) $shop['id'],
                ':owner_id'    => (int) $owner['id'],
            ]);

            self::upsertLocation((int) $shop['id'], $row);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Shop update failed: ' . $e->getMessage());
            flash('error', 'The shop could not be updated. Please try again.');
            redirect('/owner/shops/' . (int) $shop['id'] . '/edit');
        }

        flash(
            $wasApproved ? 'info' : 'success',
            $wasApproved
                ? 'Changes saved. Because your shop was already public, it has been sent back to the admin for re-verification.'
                : 'Shop details saved. Submit the listing for approval when you are ready.'
        );
        redirect('/owner/shops/' . (int) $shop['id'] . '/edit?tab=details');
    }

    public static function submitShop(string $id): void
    {
        $owner = require_owner_account();
        require_csrf();

        $shop = ShopRepository::find((int) $id);
        if (!$shop || !can_manage_shop($shop)) {
            abort(404, 'Shop not found.');
        }

        if ($owner['approval_status'] !== 'approved') {
            flash('info', 'Your owner account must be verified by the admin before your shop can be submitted for listing.');
            redirect('/owner/shops/' . (int) $shop['id'] . '/edit');
        }

        if ($shop['status'] === 'approved') {
            flash('info', 'This shop is already approved and live in the public directory.');
            redirect('/owner/shops/' . (int) $shop['id'] . '/edit');
        }

        $stmt = db()->prepare("UPDATE shops SET status = 'pending', rejection_reason = NULL, updated_at = :updated WHERE id = :id");
        $stmt->execute([':updated' => now_utc(), ':id' => (int) $shop['id']]);

        flash('success', 'Your shop has been submitted for admin approval. We will review it shortly.');
        redirect('/owner/shops/' . (int) $shop['id'] . '/edit');
    }

    public static function deleteShop(string $id): void
    {
        $owner = require_owner_account();
        require_csrf();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        if (!can_manage_shop($shop)) {
            abort(403, 'You cannot manage this shop.');
        }

        $photos = ShopRepository::photos((int) $shop['id']);
        $stmt = db()->prepare('DELETE FROM shops WHERE id = :id AND owner_id = :owner_id');
        $stmt->execute([':id' => (int) $shop['id'], ':owner_id' => (int) $owner['id']]);

        foreach ($photos as $photo) {
            delete_photo_file($photo['file_path']);
        }

        flash('success', 'Shop deleted.');
        redirect('/owner');
    }

    public static function reviews(): void
    {
        $owner = require_owner_account();

        $stmt = db()->prepare(
            "SELECT rv.*, rt.stars, s.name AS shop_name, s.id AS shop_id, u.name AS user_name
             FROM reviews rv
             JOIN shops s ON s.id = rv.shop_id
             JOIN users u ON u.id = rv.user_id
             LEFT JOIN ratings rt ON rt.review_id = rv.id
             WHERE s.owner_id = :owner_id
             ORDER BY rv.created_at DESC"
        );
        $stmt->execute([':owner_id' => (int) $owner['id']]);
        $reviews = $stmt->fetchAll();

        view('owner/reviews', [
            'pageTitle' => 'Customer Reviews — ' . config('name'),
            'bodyClass' => 'page-dashboard',
            'activeNav' => 'reviews',
            'owner'     => $owner,
            'reviews'   => $reviews,
        ], 'dashboard');
    }

    public static function profile(): void
    {
        $owner = require_owner_account();
        $user = current_user();

        view('owner/profile', [
            'pageTitle' => 'Account Settings — ' . config('name'),
            'bodyClass' => 'page-dashboard',
            'activeNav' => 'profile',
            'owner'     => $owner,
            'user'      => $user,
            'errors'    => [],
            'values'    => [
                'name'            => $user['name'],
                'phone'           => (string) $user['phone'],
                'contact_number'  => $owner['contact_number'],
                'business_permit' => (string) $owner['business_permit'],
            ],
        ], 'dashboard');
    }

    public static function updateProfile(): void
    {
        $owner = require_owner_account();
        require_csrf();
        $user = current_user();

        $values = [
            'name'            => (string) post('name'),
            'phone'           => (string) post('phone'),
            'contact_number'  => (string) post('contact_number'),
            'business_permit' => (string) post('business_permit'),
            'current_password' => (string) post('current_password'),
            'new_password'    => (string) post('new_password'),
            'new_password_confirmation' => (string) post('new_password_confirmation'),
        ];

        $errors = validate($values, [
            'name'           => 'required|max:100',
            'phone'          => 'nullable|max:30',
            'contact_number' => 'required|max:30',
            'business_permit'=> 'nullable|max:80',
        ]);

        if ($values['new_password'] !== '') {
            if (!password_verify($values['current_password'], $user['password_hash'])) {
                $errors['current_password'] = 'Your current password is incorrect.';
            }
            if (mb_strlen($values['new_password']) < 8) {
                $errors['new_password'] = 'The new password must be at least 8 characters.';
            }
            if ($values['new_password'] !== $values['new_password_confirmation']) {
                $errors['new_password_confirmation'] = 'The new passwords do not match.';
            }
        }

        if ($errors !== []) {
            view('owner/profile', [
                'pageTitle' => 'Account Settings — ' . config('name'),
                'bodyClass' => 'page-dashboard',
                'activeNav' => 'profile',
                'owner'     => $owner,
                'user'      => $user,
                'errors'    => $errors,
                'values'    => $values,
            ], 'dashboard');
            return;
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('UPDATE users SET name = :name, phone = :phone, updated_at = :updated WHERE id = :id');
            $stmt->execute([
                ':name'    => $values['name'],
                ':phone'   => $values['phone'] !== '' ? $values['phone'] : null,
                ':updated' => now_utc(),
                ':id'      => (int) $user['id'],
            ]);

            $stmt = $pdo->prepare(
                'UPDATE shop_owners SET owner_name = :owner_name, contact_number = :contact,
                        business_permit = :permit, updated_at = :updated
                 WHERE id = :id'
            );
            $stmt->execute([
                ':owner_name' => $values['name'],
                ':contact'    => $values['contact_number'],
                ':permit'     => $values['business_permit'] !== '' ? $values['business_permit'] : null,
                ':updated'    => now_utc(),
                ':id'         => (int) $owner['id'],
            ]);

            if ($values['new_password'] !== '') {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $stmt->execute([
                    ':hash' => password_hash($values['new_password'], PASSWORD_DEFAULT),
                    ':id'   => (int) $user['id'],
                ]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Owner profile update failed: ' . $e->getMessage());
            flash('error', 'Your settings could not be saved.');
            redirect('/owner/profile');
        }

        flash('success', 'Account settings updated.');
        redirect('/owner/profile');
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
