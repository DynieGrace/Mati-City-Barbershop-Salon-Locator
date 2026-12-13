<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Concerns\ShopAssetActions;
use App\ShopInput;
use App\ShopRepository;

final class AdminController
{
    use ShopAssetActions;

    public static function dashboard(): void
    {
        require_role('admin');
        $pdo = db();

        $stats = [
            'customers'       => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
            'owners'          => (int) $pdo->query('SELECT COUNT(*) FROM shop_owners')->fetchColumn(),
            'owners_pending'  => (int) $pdo->query("SELECT COUNT(*) FROM shop_owners WHERE approval_status='pending'")->fetchColumn(),
            'shops'           => (int) $pdo->query('SELECT COUNT(*) FROM shops')->fetchColumn(),
            'shops_approved'  => (int) $pdo->query("SELECT COUNT(*) FROM shops WHERE status='approved'")->fetchColumn(),
            'shops_pending'   => (int) $pdo->query("SELECT COUNT(*) FROM shops WHERE status='pending'")->fetchColumn(),
            'reviews'         => (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
            'rating'          => (float) ($pdo->query("SELECT ROUND(AVG(rt.stars),1) FROM ratings rt JOIN reviews rv ON rv.id=rt.review_id WHERE rv.status='published'")->fetchColumn() ?: 0),
        ];

        $pendingOwners = $pdo->query(
            "SELECT o.*, u.name AS user_name, u.email, u.created_at AS registered_at,
                    (SELECT COUNT(*) FROM shops s WHERE s.owner_id = o.id) AS shop_count
             FROM shop_owners o JOIN users u ON u.id = o.user_id
             WHERE o.approval_status = 'pending'
             ORDER BY o.created_at ASC LIMIT 5"
        )->fetchAll();

        $pendingShops = $pdo->query(
            "SELECT s.*, c.name AS category_name, o.owner_name, o.approval_status AS owner_approval,
                    (SELECT p.file_path FROM shop_photos p WHERE p.shop_id=s.id ORDER BY p.is_cover DESC, p.sort_order ASC LIMIT 1) AS cover_path
             FROM shops s JOIN shop_categories c ON c.id=s.category_id JOIN shop_owners o ON o.id=s.owner_id
             WHERE s.status = 'pending'
             ORDER BY s.created_at ASC LIMIT 5"
        )->fetchAll();

        $recentUsers = $pdo->query(
            "SELECT * FROM users ORDER BY created_at DESC LIMIT 6"
        )->fetchAll();

        $recentReviews = $pdo->query(
            "SELECT rv.*, rt.stars, u.name AS user_name, s.name AS shop_name, s.id AS shop_id
             FROM reviews rv JOIN users u ON u.id=rv.user_id JOIN shops s ON s.id=rv.shop_id
             LEFT JOIN ratings rt ON rt.review_id=rv.id
             ORDER BY rv.created_at DESC LIMIT 5"
        )->fetchAll();

        $categoryStats = $pdo->query(
            "SELECT c.name, c.icon, COUNT(s.id) AS total
             FROM shop_categories c LEFT JOIN shops s ON s.category_id=c.id AND s.status='approved'
             GROUP BY c.id ORDER BY total DESC, c.name ASC"
        )->fetchAll();

        view('admin/dashboard', [
            'pageTitle'      => 'Admin Dashboard — ' . config('name'),
            'bodyClass'      => 'page-dashboard',
            'activeNav'      => 'overview',
            'stats'          => $stats,
            'pendingOwners'  => $pendingOwners,
            'pendingShops'   => $pendingShops,
            'recentUsers'    => $recentUsers,
            'recentReviews'  => $recentReviews,
            'categoryStats'  => $categoryStats,
        ], 'dashboard');
    }

    // ---------------------------------------------------------------------
    // Owner approvals
    // ---------------------------------------------------------------------

    public static function owners(): void
    {
        require_role('admin');

        $status = (string) query('status');
        $q = trim((string) query('q'));
        $page = max(1, (int) query('page', 1));
        $perPage = (int) config('admin_per_page');

        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'o.approval_status = :status';
            $params[':status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(o.owner_name LIKE :q OR u.email LIKE :q OR o.business_permit LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = db()->prepare(
            'SELECT COUNT(*) FROM shop_owners o JOIN users u ON u.id=o.user_id WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $pagination = paginate((int) $countStmt->fetchColumn(), $perPage, $page);

        $stmt = db()->prepare(
            "SELECT o.*, u.name AS user_name, u.email, u.phone AS user_phone, u.status AS user_status,
                    u.created_at AS registered_at,
                    (SELECT COUNT(*) FROM shops s WHERE s.owner_id=o.id) AS shop_count,
                    (SELECT COUNT(*) FROM shops s WHERE s.owner_id=o.id AND s.status='pending') AS pending_shops
             FROM shop_owners o JOIN users u ON u.id=o.user_id
             WHERE {$whereSql}
             ORDER BY CASE o.approval_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END, o.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        view('admin/owners', [
            'pageTitle'  => 'Shop Owners — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'owners',
            'owners'     => $stmt->fetchAll(),
            'pagination' => $pagination,
            'filters'    => ['status' => $status, 'q' => $q],
        ], 'dashboard');
    }

    public static function approveOwner(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        $stmt = db()->prepare(
            "UPDATE shop_owners SET approval_status='approved', reviewed_by=:admin, reviewed_at=:now,
                    admin_notes=NULL, updated_at=:now WHERE id=:id"
        );
        $stmt->execute([':admin' => (int) $admin['id'], ':now' => now_utc(), ':id' => (int) $id]);

        flash('success', 'Owner account approved. They can now submit shop listings for review.');
        redirect(safe_next((string) post('return')) ?: '/admin/owners');
    }

    public static function rejectOwner(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();
        $note = mb_substr((string) post('admin_notes'), 0, 500);

        $stmt = db()->prepare(
            "UPDATE shop_owners SET approval_status='rejected', reviewed_by=:admin, reviewed_at=:now,
                    admin_notes=:notes, updated_at=:now WHERE id=:id"
        );
        $stmt->execute([
            ':admin' => (int) $admin['id'],
            ':now'   => now_utc(),
            ':notes' => $note !== '' ? $note : null,
            ':id'    => (int) $id,
        ]);

        flash('success', 'Owner application rejected.');
        redirect(safe_next((string) post('return')) ?: '/admin/owners');
    }

    // ---------------------------------------------------------------------
    // Shop management
    // ---------------------------------------------------------------------

    public static function shops(): void
    {
        require_role('admin');

        $status = (string) query('status');
        $q = trim((string) query('q'));
        $category = (int) query('category', 0);
        $page = max(1, (int) query('page', 1));
        $perPage = (int) config('admin_per_page');

        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected', 'archived'], true)) {
            $where[] = 's.status = :status';
            $params[':status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(s.name LIKE :q OR s.address LIKE :q OR o.owner_name LIKE :q OR u.email LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($category > 0) {
            $where[] = 's.category_id = :category';
            $params[':category'] = $category;
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = db()->prepare(
            'SELECT COUNT(*) FROM shops s
             JOIN shop_categories c ON c.id=s.category_id
             JOIN shop_owners o ON o.id=s.owner_id
             JOIN users u ON u.id=o.user_id
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $pagination = paginate((int) $countStmt->fetchColumn(), $perPage, $page);

        $stmt = db()->prepare(
            "SELECT s.*, c.name AS category_name, c.kind AS category_kind, o.owner_name, o.approval_status AS owner_approval,
                    u.email AS owner_email, l.latitude, l.longitude,
                    (SELECT p.file_path FROM shop_photos p WHERE p.shop_id=s.id ORDER BY p.is_cover DESC, p.sort_order ASC LIMIT 1) AS cover_path,
                    (SELECT COUNT(*) FROM services sv WHERE sv.shop_id=s.id) AS service_count,
                    (SELECT COUNT(*) FROM shop_photos p2 WHERE p2.shop_id=s.id) AS photo_count,
                    (SELECT ROUND(AVG(rt.stars),1) FROM ratings rt JOIN reviews rv ON rv.id=rt.review_id WHERE rt.shop_id=s.id AND rv.status='published') AS rating_avg,
                    (SELECT COUNT(*) FROM reviews rv2 WHERE rv2.shop_id=s.id) AS review_count
             FROM shops s
             JOIN shop_categories c ON c.id=s.category_id
             JOIN shop_owners o ON o.id=s.owner_id
             JOIN users u ON u.id=o.user_id
             LEFT JOIN shop_locations l ON l.shop_id=s.id
             WHERE {$whereSql}
             ORDER BY CASE s.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'rejected' THEN 2 ELSE 3 END, s.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        view('admin/shops', [
            'pageTitle'  => 'Shops — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'shops',
            'shops'      => $stmt->fetchAll(),
            'pagination' => $pagination,
            'categories' => ShopRepository::categories(),
            'filters'    => ['status' => $status, 'q' => $q, 'category' => $category],
        ], 'dashboard');
    }

    public static function createShop(): void
    {
        require_role('admin');

        $values = [
            'name'           => '',
            'category_id'    => 0,
            'description'    => '',
            'contact_number' => '',
            'email'          => '',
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
            'status'         => 'approved',
            'is_featured'    => 0,
            'owner_id'       => 0,
            'rejection_reason' => '',
        ];

        view('admin/shop-form', [
            'pageTitle'  => 'Add a shop — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'shops',
            'shop'       => null,
            'values'     => $values,
            'errors'     => [],
            'categories' => ShopRepository::categories(),
            'owners'     => self::ownerOptions(),
            'action'     => url('/admin/shops'),
        ], 'dashboard');
    }

    public static function storeShop(): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        $input = ShopInput::fromRequest();
        $errors = ShopInput::validate($input, true);

        if ($errors !== []) {
            view('admin/shop-form', [
                'pageTitle'  => 'Add a shop — Admin — ' . config('name'),
                'bodyClass'  => 'page-dashboard',
                'activeNav'  => 'shops',
                'shop'       => null,
                'values'     => $input,
                'errors'     => $errors,
                'categories' => ShopRepository::categories(),
                'owners'     => self::ownerOptions(),
                'action'     => url('/admin/shops'),
            ], 'dashboard');
            return;
        }

        $row = ShopInput::toRow($input);
        $pdo = db();
        $status = $input['status'];
        $rejection = mb_substr((string) post('rejection_reason'), 0, 500);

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
                ':owner_id'    => (int) $input['owner_id'],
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
                ':rejection'   => $status === 'rejected' && $rejection !== '' ? $rejection : null,
                ':featured'    => (int) $input['is_featured'],
                ':approved_by' => $status === 'approved' ? (int) $admin['id'] : null,
                ':approved_at' => $status === 'approved' ? now_utc() : null,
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
            error_log('Admin shop create failed: ' . $e->getMessage());
            flash('error', 'The shop could not be saved.');
            redirect('/admin/shops/new');
        }

        flash('success', 'Shop record created.');
        redirect('/admin/shops/' . $shopId . '/edit');
    }

    public static function editShop(string $id): void
    {
        require_role('admin');
        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }

        $tab = (string) query('tab', 'details');
        if (!in_array($tab, ['details', 'services', 'photos', 'reviews'], true)) {
            $tab = 'details';
        }

        view('admin/shop-manage', [
            'pageTitle'  => $shop['name'] . ' — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'shops',
            'shop'       => $shop,
            'photos'     => ShopRepository::photos((int) $shop['id']),
            'services'   => ShopRepository::services((int) $shop['id']),
            'reviews'    => ShopRepository::reviews((int) $shop['id'], false),
            'breakdown'  => ShopRepository::ratingBreakdown((int) $shop['id']),
            'categories' => ShopRepository::categories(),
            'owners'     => self::ownerOptions(),
            'tab'        => $tab,
            'actionBase' => '/admin/shops/' . (int) $shop['id'],
            'isAdmin'    => true,
        ], 'dashboard');
    }

    public static function updateShop(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }

        $input = ShopInput::fromRequest();
        $errors = ShopInput::validate($input, true);

        if ($errors !== []) {
            view('admin/shop-manage', [
                'pageTitle'  => $shop['name'] . ' — Admin — ' . config('name'),
                'bodyClass'  => 'page-dashboard',
                'activeNav'  => 'shops',
                'shop'       => array_merge($shop, ['operating_hours' => json_encode($input['hours'])]),
                'values'     => $input,
                'errors'     => $errors,
                'photos'     => ShopRepository::photos((int) $shop['id']),
                'services'   => ShopRepository::services((int) $shop['id']),
                'reviews'    => ShopRepository::reviews((int) $shop['id'], false),
                'breakdown'  => ShopRepository::ratingBreakdown((int) $shop['id']),
                'categories' => ShopRepository::categories(),
                'owners'     => self::ownerOptions(),
                'tab'        => 'details',
                'actionBase' => '/admin/shops/' . (int) $shop['id'],
                'isAdmin'    => true,
            ], 'dashboard');
            return;
        }

        $row = ShopInput::toRow($input);
        $status = $input['status'];
        $rejection = mb_substr((string) post('rejection_reason'), 0, 500);
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'UPDATE shops SET owner_id=:owner_id, category_id=:category_id, name=:name, address=:address,
                        barangay=:barangay, contact_number=:contact, email=:email, description=:description,
                        operating_hours=:hours, chairs=:chairs, stations=:stations, capacity=:capacity,
                        price_range=:price_range, status=:status, rejection_reason=:rejection,
                        is_featured=:featured, approved_by=:approved_by, approved_at=:approved_at, updated_at=:updated
                 WHERE id=:id'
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
                ':rejection'  => $status === 'rejected' && $rejection !== '' ? $rejection : null,
                ':featured'   => (int) $input['is_featured'],
                ':approved_by'=> $status === 'approved' ? (int) $admin['id'] : null,
                ':approved_at'=> $status === 'approved' ? now_utc() : null,
                ':updated'    => now_utc(),
                ':id'         => (int) $shop['id'],
            ]);

            self::upsertLocation((int) $shop['id'], $row);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin shop update failed: ' . $e->getMessage());
            flash('error', 'The shop could not be updated.');
            redirect('/admin/shops/' . (int) $shop['id'] . '/edit');
        }

        flash('success', 'Shop record updated.');
        redirect('/admin/shops/' . (int) $shop['id'] . '/edit');
    }

    public static function approveShop(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        if ($shop['owner_approval'] !== 'approved') {
            flash('error', 'Approve the owner account first. A shop cannot be public while its owner is unverified.');
            redirect(safe_next((string) post('return')) ?: '/admin/shops');
        }

        $stmt = db()->prepare(
            "UPDATE shops SET status='approved', rejection_reason=NULL, approved_by=:admin,
                    approved_at=:now, updated_at=:now WHERE id=:id"
        );
        $stmt->execute([':admin' => (int) $admin['id'], ':now' => now_utc(), ':id' => (int) $shop['id']]);

        flash('success', 'Shop approved and published to the public directory.');
        redirect(safe_next((string) post('return')) ?: '/admin/shops');
    }

    public static function rejectShop(string $id): void
    {
        require_role('admin');
        require_csrf();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        $reason = mb_substr((string) post('rejection_reason'), 0, 500);

        $stmt = db()->prepare(
            "UPDATE shops SET status='rejected', rejection_reason=:reason, approved_by=NULL,
                    approved_at=NULL, updated_at=:now WHERE id=:id"
        );
        $stmt->execute([
            ':reason' => $reason !== '' ? $reason : 'The listing did not meet the verification requirements.',
            ':now'    => now_utc(),
            ':id'     => (int) $shop['id'],
        ]);

        flash('success', 'Shop listing rejected. The owner can update and resubmit it.');
        redirect(safe_next((string) post('return')) ?: '/admin/shops');
    }

    public static function toggleFeatured(string $id): void
    {
        require_role('admin');
        require_csrf();

        $stmt = db()->prepare('UPDATE shops SET is_featured = CASE WHEN is_featured = 1 THEN 0 ELSE 1 END, updated_at = :now WHERE id = :id');
        $stmt->execute([':now' => now_utc(), ':id' => (int) $id]);

        flash('success', 'Featured status updated.');
        redirect(safe_next((string) post('return')) ?: '/admin/shops');
    }

    public static function deleteShop(string $id): void
    {
        require_role('admin');
        require_csrf();

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            abort(404, 'Shop not found.');
        }
        $photos = ShopRepository::photos((int) $shop['id']);

        $stmt = db()->prepare('DELETE FROM shops WHERE id = :id');
        $stmt->execute([':id' => (int) $shop['id']]);
        foreach ($photos as $photo) {
            delete_photo_file($photo['file_path']);
        }

        flash('success', 'Shop and all related records deleted.');
        redirect('/admin/shops');
    }

    // ---------------------------------------------------------------------
    // Categories
    // ---------------------------------------------------------------------

    public static function categories(): void
    {
        require_role('admin');

        $categories = db()->query(
            'SELECT c.*, (SELECT COUNT(*) FROM shops s WHERE s.category_id=c.id) AS shop_count
             FROM shop_categories c ORDER BY c.name ASC'
        )->fetchAll();

        view('admin/categories', [
            'pageTitle'  => 'Shop Categories — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'categories',
            'categories' => $categories,
            'errors'     => [],
            'values'     => ['name' => '', 'kind' => 'both', 'icon' => 'scissors', 'description' => ''],
        ], 'dashboard');
    }

    public static function storeCategory(): void
    {
        require_role('admin');
        require_csrf();

        $values = [
            'name'        => (string) post('name'),
            'kind'        => (string) post('kind', 'both'),
            'icon'        => (string) post('icon', 'scissors'),
            'description' => (string) post('description'),
        ];
        $errors = self::validateCategory($values);

        if ($errors !== []) {
            $categories = db()->query(
                'SELECT c.*, (SELECT COUNT(*) FROM shops s WHERE s.category_id=c.id) AS shop_count
                 FROM shop_categories c ORDER BY c.name ASC'
            )->fetchAll();
            view('admin/categories', [
                'pageTitle'  => 'Shop Categories — Admin — ' . config('name'),
                'bodyClass'  => 'page-dashboard',
                'activeNav'  => 'categories',
                'categories' => $categories,
                'errors'     => $errors,
                'values'     => $values,
            ], 'dashboard');
            return;
        }

        $stmt = db()->prepare(
            'INSERT INTO shop_categories (name, slug, kind, icon, description, created_at)
             VALUES (:name, :slug, :kind, :icon, :description, :created)'
        );
        $stmt->execute([
            ':name'        => $values['name'],
            ':slug'        => unique_slug('shop_categories', $values['name']),
            ':kind'        => $values['kind'],
            ':icon'        => $values['icon'],
            ':description' => $values['description'] !== '' ? $values['description'] : null,
            ':created'     => now_utc(),
        ]);

        flash('success', 'Category created.');
        redirect('/admin/categories');
    }

    public static function updateCategory(string $id): void
    {
        require_role('admin');
        require_csrf();

        $stmt = db()->prepare('SELECT * FROM shop_categories WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        $category = $stmt->fetch();
        if (!$category) {
            abort(404, 'Category not found.');
        }

        $values = [
            'name'        => (string) post('name'),
            'kind'        => (string) post('kind', 'both'),
            'icon'        => (string) post('icon', 'scissors'),
            'description' => (string) post('description'),
        ];
        $errors = self::validateCategory($values, (int) $category['id']);

        if ($errors !== []) {
            flash('error', reset($errors));
            redirect('/admin/categories');
        }

        $stmt = db()->prepare(
            'UPDATE shop_categories SET name=:name, slug=:slug, kind=:kind, icon=:icon, description=:description WHERE id=:id'
        );
        $stmt->execute([
            ':name'        => $values['name'],
            ':slug'        => unique_slug('shop_categories', $values['name'], (int) $category['id']),
            ':kind'        => $values['kind'],
            ':icon'        => $values['icon'],
            ':description' => $values['description'] !== '' ? $values['description'] : null,
            ':id'          => (int) $category['id'],
        ]);

        flash('success', 'Category updated.');
        redirect('/admin/categories');
    }

    public static function deleteCategory(string $id): void
    {
        require_role('admin');
        require_csrf();

        $stmt = db()->prepare('SELECT COUNT(*) FROM shops WHERE category_id = :id');
        $stmt->execute([':id' => (int) $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'This category is in use by one or more shops. Reassign those shops before deleting it.');
            redirect('/admin/categories');
        }

        $stmt = db()->prepare('DELETE FROM shop_categories WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);

        flash('success', 'Category deleted.');
        redirect('/admin/categories');
    }

    private static function validateCategory(array $values, ?int $ignoreId = null): array
    {
        $errors = [];
        if (mb_strlen($values['name']) < 2 || mb_strlen($values['name']) > 60) {
            $errors['name'] = 'Category names must be 2–60 characters.';
        }
        if (!in_array($values['kind'], ['barbershop', 'salon', 'both'], true)) {
            $errors['kind'] = 'Choose a valid category type.';
        }
        if (!in_array($values['icon'], ['scissors', 'sparkles', 'flower', 'spa', 'brush', 'star'], true)) {
            $errors['icon'] = 'Choose a valid icon.';
        }
        if (mb_strlen($values['description']) > 300) {
            $errors['description'] = 'Keep descriptions under 300 characters.';
        }
        if (!isset($errors['name'])) {
            $sql = 'SELECT COUNT(*) FROM shop_categories WHERE name = :name';
            $params = [':name' => $values['name']];
            if ($ignoreId !== null) {
                $sql .= ' AND id != :id';
                $params[':id'] = $ignoreId;
            }
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['name'] = 'A category with this name already exists.';
            }
        }
        return $errors;
    }

    // ---------------------------------------------------------------------
    // Users
    // ---------------------------------------------------------------------

    public static function users(): void
    {
        require_role('admin');

        $role = (string) query('role');
        $status = (string) query('status');
        $q = trim((string) query('q'));
        $page = max(1, (int) query('page', 1));
        $perPage = (int) config('admin_per_page');

        $where = ['1=1'];
        $params = [];
        if (in_array($role, ['customer', 'owner', 'admin'], true)) {
            $where[] = 'u.role = :role';
            $params[':role'] = $role;
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $where[] = 'u.status = :status';
            $params[':status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(u.name LIKE :q OR u.email LIKE :q OR u.phone LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = db()->prepare('SELECT COUNT(*) FROM users u WHERE ' . $whereSql);
        $countStmt->execute($params);
        $pagination = paginate((int) $countStmt->fetchColumn(), $perPage, $page);

        $stmt = db()->prepare(
            "SELECT u.*, o.id AS owner_id, o.approval_status AS owner_approval,
                    (SELECT COUNT(*) FROM shops s WHERE s.owner_id=o.id) AS shop_count
             FROM users u LEFT JOIN shop_owners o ON o.user_id=u.id
             WHERE {$whereSql}
             ORDER BY u.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        view('admin/users', [
            'pageTitle'  => 'User Accounts — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'users',
            'users'      => $stmt->fetchAll(),
            'pagination' => $pagination,
            'filters'    => ['role' => $role, 'status' => $status, 'q' => $q],
        ], 'dashboard');
    }

    public static function toggleUserStatus(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        if ((int) $admin['id'] === (int) $id) {
            flash('error', 'You cannot suspend your own account.');
            redirect('/admin/users');
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        $user = $stmt->fetch();
        if (!$user) {
            abort(404, 'User not found.');
        }
        if ($user['role'] === 'admin') {
            flash('error', 'Administrator accounts cannot be suspended here.');
            redirect('/admin/users');
        }

        $newStatus = $user['status'] === 'active' ? 'suspended' : 'active';
        $stmt = db()->prepare('UPDATE users SET status = :status, updated_at = :now WHERE id = :id');
        $stmt->execute([':status' => $newStatus, ':now' => now_utc(), ':id' => (int) $id]);

        flash('success', 'Account ' . $newStatus . '.');
        redirect(safe_next((string) post('return')) ?: '/admin/users');
    }

    public static function deleteUser(string $id): void
    {
        require_role('admin');
        require_csrf();
        $admin = current_user();

        if ((int) $admin['id'] === (int) $id) {
            flash('error', 'You cannot delete your own account.');
            redirect('/admin/users');
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        $user = $stmt->fetch();
        if (!$user) {
            abort(404, 'User not found.');
        }
        if ($user['role'] === 'admin') {
            flash('error', 'Administrator accounts cannot be deleted here.');
            redirect('/admin/users');
        }

        // Clean up any uploaded photos belonging to this owner's shops.
        $stmt = db()->prepare(
            'SELECT p.file_path FROM shop_photos p
             JOIN shops s ON s.id=p.shop_id JOIN shop_owners o ON o.id=s.owner_id
             WHERE o.user_id = :user_id'
        );
        $stmt->execute([':user_id' => (int) $id]);
        $photos = $stmt->fetchAll();

        $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        foreach ($photos as $photo) {
            delete_photo_file($photo['file_path']);
        }

        flash('success', 'User account and related data deleted.');
        redirect('/admin/users');
    }

    // ---------------------------------------------------------------------
    // Reviews
    // ---------------------------------------------------------------------

    public static function reviews(): void
    {
        require_role('admin');

        $status = (string) query('status');
        $q = trim((string) query('q'));
        $page = max(1, (int) query('page', 1));
        $perPage = (int) config('admin_per_page');

        $where = ['1=1'];
        $params = [];
        if (in_array($status, ['published', 'hidden'], true)) {
            $where[] = 'rv.status = :status';
            $params[':status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(rv.body LIKE :q OR rv.title LIKE :q OR u.name LIKE :q OR s.name LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = db()->prepare(
            'SELECT COUNT(*) FROM reviews rv JOIN users u ON u.id=rv.user_id JOIN shops s ON s.id=rv.shop_id WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $pagination = paginate((int) $countStmt->fetchColumn(), $perPage, $page);

        $stmt = db()->prepare(
            "SELECT rv.*, rt.stars, u.name AS user_name, u.email AS user_email, s.name AS shop_name, s.id AS shop_id
             FROM reviews rv JOIN users u ON u.id=rv.user_id JOIN shops s ON s.id=rv.shop_id
             LEFT JOIN ratings rt ON rt.review_id=rv.id
             WHERE {$whereSql}
             ORDER BY CASE rv.status WHEN 'published' THEN 0 ELSE 1 END, rv.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        view('admin/reviews', [
            'pageTitle'  => 'Reviews — Admin — ' . config('name'),
            'bodyClass'  => 'page-dashboard',
            'activeNav'  => 'reviews',
            'reviews'    => $stmt->fetchAll(),
            'pagination' => $pagination,
            'filters'    => ['status' => $status, 'q' => $q],
        ], 'dashboard');
    }

    public static function setReviewStatus(string $id): void
    {
        require_role('admin');
        require_csrf();

        $status = (string) post('status');
        if (!in_array($status, ['published', 'hidden'], true)) {
            flash('error', 'Invalid review status.');
            redirect('/admin/reviews');
        }

        $stmt = db()->prepare('UPDATE reviews SET status = :status, updated_at = :now WHERE id = :id');
        $stmt->execute([':status' => $status, ':now' => now_utc(), ':id' => (int) $id]);

        flash('success', 'Review ' . ($status === 'published' ? 'published' : 'hidden') . '.');
        redirect(safe_next((string) post('return')) ?: '/admin/reviews');
    }

    public static function deleteReview(string $id): void
    {
        require_role('admin');
        require_csrf();

        $stmt = db()->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);

        flash('success', 'Review deleted.');
        redirect('/admin/reviews');
    }

    // ---------------------------------------------------------------------
    // Map
    // ---------------------------------------------------------------------

    public static function map(): void
    {
        require_role('admin');

        $shops = db()->query(
            "SELECT s.id, s.name, s.slug, s.status, s.is_featured, s.contact_number, s.address, s.barangay,
                    c.name AS category_name, c.kind AS category_kind, o.approval_status AS owner_approval,
                    l.latitude, l.longitude,
                    (SELECT p.file_path FROM shop_photos p WHERE p.shop_id=s.id ORDER BY p.is_cover DESC, p.sort_order ASC LIMIT 1) AS cover_path
             FROM shops s
             JOIN shop_categories c ON c.id=s.category_id
             JOIN shop_owners o ON o.id=s.owner_id
             LEFT JOIN shop_locations l ON l.shop_id=s.id
             WHERE l.latitude IS NOT NULL AND l.longitude IS NOT NULL
             ORDER BY s.name ASC"
        )->fetchAll();

        view('admin/map', [
            'pageTitle' => 'City Map — Admin — ' . config('name'),
            'bodyClass' => 'page-dashboard page-map-admin',
            'activeNav' => 'map',
            'shops'     => $shops,
        ], 'dashboard');
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private static function ownerOptions(): array
    {
        return db()->query(
            'SELECT o.*, u.email, u.status AS user_status
             FROM shop_owners o JOIN users u ON u.id=o.user_id
             ORDER BY CASE o.approval_status WHEN \'approved\' THEN 0 ELSE 1 END, o.owner_name ASC'
        )->fetchAll();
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
