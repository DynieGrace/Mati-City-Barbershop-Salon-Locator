<?php
declare(strict_types=1);

namespace App;

final class ShopRepository
{
    private const SELECT = "SELECT s.*,
            c.name AS category_name, c.slug AS category_slug, c.kind AS category_kind, c.icon AS category_icon,
            l.latitude, l.longitude, l.landmark,
            o.approval_status AS owner_approval, o.owner_name, ou.name AS owner_user_name, ou.email AS owner_email,
            (SELECT p.file_path FROM shop_photos p WHERE p.shop_id = s.id ORDER BY p.is_cover DESC, p.sort_order ASC, p.id ASC LIMIT 1) AS cover_path,
            (SELECT COUNT(*) FROM reviews rv WHERE rv.shop_id = s.id AND rv.status = 'published') AS review_count,
            (SELECT ROUND(AVG(rt.stars), 1) FROM ratings rt
                JOIN reviews rv2 ON rv2.id = rt.review_id
                WHERE rt.shop_id = s.id AND rv2.status = 'published') AS rating_avg,
            (SELECT MIN(sv.price) FROM services sv WHERE sv.shop_id = s.id AND sv.is_active = 1) AS min_price,
            (SELECT COUNT(*) FROM services sv2 WHERE sv2.shop_id = s.id AND sv2.is_active = 1) AS service_count
        FROM shops s
        JOIN shop_categories c ON c.id = s.category_id
        JOIN shop_owners o ON o.id = s.owner_id
        JOIN users ou ON ou.id = o.user_id
        LEFT JOIN shop_locations l ON l.shop_id = s.id";

    private const PUBLIC_WHERE = "s.status = 'approved' AND o.approval_status = 'approved' AND ou.status = 'active'";

    /**
     * Search/filter approved shops. Supports pagination and proximity sorting.
     *
     * @return array{rows:array,pagination:array,filters:array}
     */
    public static function publicFilter(array $filters = [], int $page = 1, int $perPage = 9): array
    {
        $where = [self::PUBLIC_WHERE];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(s.name LIKE :q OR s.description LIKE :q OR s.address LIKE :q OR s.barangay LIKE :q
                        OR EXISTS (SELECT 1 FROM services svq WHERE svq.shop_id = s.id AND svq.name LIKE :q))";
            $params[':q'] = '%' . $q . '%';
        }

        $category = (int) ($filters['category'] ?? 0);
        if ($category > 0) {
            $where[] = 's.category_id = :category';
            $params[':category'] = $category;
        }

        $kind = (string) ($filters['kind'] ?? '');
        if ($kind === 'barbershop') {
            $where[] = "c.kind IN ('barbershop', 'both')";
        } elseif ($kind === 'salon') {
            $where[] = "c.kind IN ('salon', 'both')";
        }

        $barangay = trim((string) ($filters['barangay'] ?? ''));
        if ($barangay !== '') {
            $where[] = 's.barangay = :barangay';
            $params[':barangay'] = $barangay;
        }

        $service = trim((string) ($filters['service'] ?? ''));
        if ($service !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM services svf WHERE svf.shop_id = s.id AND svf.name LIKE :service AND svf.is_active = 1)';
            $params[':service'] = '%' . $service . '%';
        }

        $featured = !empty($filters['featured']);
        if ($featured) {
            $where[] = 's.is_featured = 1';
        }

        $whereSql = implode(' AND ', $where);

        $lat = isset($filters['lat']) && is_numeric($filters['lat']) ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) && is_numeric($filters['lng']) ? (float) $filters['lng'] : null;
        $radius = isset($filters['radius']) && is_numeric($filters['radius']) ? (float) $filters['radius'] : null;

        // Proximity mode: fetch matches, calculate exact distances in PHP.
        if ($lat !== null && $lng !== null) {
            $stmt = db()->prepare(self::SELECT . ' WHERE ' . $whereSql . " AND l.latitude IS NOT NULL AND l.longitude IS NOT NULL");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            foreach ($rows as &$row) {
                $row['distance_km'] = distance_km($lat, $lng, (float) $row['latitude'], (float) $row['longitude']);
            }
            unset($row);

            if ($radius !== null && $radius > 0) {
                $rows = array_values(array_filter($rows, static fn (array $r): bool => $r['distance_km'] <= $radius));
            }

            usort($rows, static fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);

            $total = count($rows);
            $pagination = paginate($total, $perPage, $page);
            $rows = array_slice($rows, $pagination['offset'], $perPage);
            $rows = self::attachServices($rows);

            return ['rows' => $rows, 'pagination' => $pagination, 'filters' => $filters];
        }

        $countStmt = db()->prepare(
            'SELECT COUNT(*) FROM shops s
             JOIN shop_categories c ON c.id = s.category_id
             JOIN shop_owners o ON o.id = s.owner_id
             JOIN users ou ON ou.id = o.user_id
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pagination = paginate($total, $perPage, $page);

        $order = self::orderSql((string) ($filters['sort'] ?? 'newest'));

        $stmt = db()->prepare(self::SELECT . ' WHERE ' . $whereSql . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();
        $rows = self::attachServices($stmt->fetchAll());

        return ['rows' => $rows, 'pagination' => $pagination, 'filters' => $filters];
    }

    /**
     * API list query with explicit visibility:
     *   public — only shops that pass the public-visibility rule
     *   owner  — public shops plus the owner's own listings of any status
     *   all    — every listing (administrators)
     */
    public static function apiList(
        array $filters,
        int $page,
        int $perPage,
        string $visibility = 'public',
        ?int $ownerId = null
    ): array {
        $where = [];
        $params = [];

        if ($visibility === 'all') {
            $where[] = '1 = 1';
        } elseif ($visibility === 'owner' && $ownerId !== null) {
            $where[] = '(' . self::PUBLIC_WHERE . ' OR s.owner_id = :owner_id)';
            $params[':owner_id'] = $ownerId;
        } else {
            $where[] = self::PUBLIC_WHERE;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(s.name LIKE :q OR s.description LIKE :q OR s.address LIKE :q OR s.barangay LIKE :q
                        OR EXISTS (SELECT 1 FROM services svq WHERE svq.shop_id = s.id AND svq.name LIKE :q))";
            $params[':q'] = '%' . $q . '%';
        }

        $category = (int) ($filters['category'] ?? 0);
        if ($category > 0) {
            $where[] = 's.category_id = :category';
            $params[':category'] = $category;
        }

        $kind = (string) ($filters['kind'] ?? '');
        if ($kind === 'barbershop') {
            $where[] = "c.kind IN ('barbershop', 'both')";
        } elseif ($kind === 'salon') {
            $where[] = "c.kind IN ('salon', 'both')";
        }

        $barangay = trim((string) ($filters['barangay'] ?? ''));
        if ($barangay !== '') {
            $where[] = 's.barangay = :barangay';
            $params[':barangay'] = $barangay;
        }

        if (!empty($filters['featured'])) {
            $where[] = 's.is_featured = 1';
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, ['pending', 'approved', 'rejected', 'archived'], true) && $visibility !== 'public') {
            $where[] = 's.status = :status';
            $params[':status'] = $status;
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = db()->prepare(
            'SELECT COUNT(*) FROM shops s
             JOIN shop_categories c ON c.id = s.category_id
             JOIN shop_owners o ON o.id = s.owner_id
             JOIN users ou ON ou.id = o.user_id
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $pagination = paginate($total, $perPage, $page);

        $order = self::orderSql((string) ($filters['sort'] ?? 'newest'));
        $stmt = db()->prepare(self::SELECT . ' WHERE ' . $whereSql . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'       => self::attachServices($stmt->fetchAll()),
            'pagination' => $pagination,
        ];
    }

    private static function orderSql(string $sort): string
    {
        return match ($sort) {
            'rating'     => '(rating_avg IS NULL) ASC, rating_avg DESC, review_count DESC',
            'name'       => 's.name COLLATE NOCASE ASC',
            'price_low'  => '(min_price IS NULL) ASC, min_price ASC',
            'price_high' => '(min_price IS NULL) ASC, min_price DESC',
            'featured'   => 's.is_featured DESC, s.created_at DESC',
            default      => 's.created_at DESC',
        };
    }

    public static function allPublic(array $filters = []): array
    {
        $where = [self::PUBLIC_WHERE];
        $params = [];

        $kind = (string) ($filters['kind'] ?? '');
        if ($kind === 'barbershop') {
            $where[] = "c.kind IN ('barbershop', 'both')";
        } elseif ($kind === 'salon') {
            $where[] = "c.kind IN ('salon', 'both')";
        }
        if (!empty($filters['q'])) {
            $where[] = '(s.name LIKE :q OR s.address LIKE :q OR s.barangay LIKE :q
                         OR EXISTS (SELECT 1 FROM services svq WHERE svq.shop_id = s.id AND svq.name LIKE :q))';
            $params[':q'] = '%' . trim((string) $filters['q']) . '%';
        }

        $stmt = db()->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY s.is_featured DESC, s.name ASC');
        $stmt->execute($params);
        $rows = self::attachServices($stmt->fetchAll());

        return array_values(array_filter($rows, static fn (array $r): bool => $r['latitude'] !== null && $r['longitude'] !== null));
    }

    public static function findPublic(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE s.id = :id AND ' . self::PUBLIC_WHERE . ' LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::attachServices([$row])[0] : null;
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE s.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::attachServices([$row])[0] : null;
    }

    /** Attach up to four active service names to each shop row. */
    public static function attachServices(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            "SELECT id, shop_id, name, price, duration_minutes FROM services
             WHERE shop_id IN ({$placeholders}) AND is_active = 1
             ORDER BY price ASC, name ASC"
        );
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll() as $service) {
            $grouped[(int) $service['shop_id']][] = $service;
        }
        foreach ($rows as &$row) {
            $all = $grouped[(int) $row['id']] ?? [];
            $row['services'] = $all;
            $row['services_preview'] = array_slice(
                array_map(static fn (array $s): string => $s['name'], $all),
                0,
                3
            );
        }
        return $rows;
    }

    public static function services(int $shopId, bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM services WHERE shop_id = :shop_id';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY price ASC, name ASC';
        $stmt = db()->prepare($sql);
        $stmt->execute([':shop_id' => $shopId]);
        return $stmt->fetchAll();
    }

    public static function photos(int $shopId): array
    {
        $stmt = db()->prepare('SELECT * FROM shop_photos WHERE shop_id = :shop_id ORDER BY is_cover DESC, sort_order ASC, id ASC');
        $stmt->execute([':shop_id' => $shopId]);
        return $stmt->fetchAll();
    }

    public static function reviews(int $shopId, bool $publishedOnly = true): array
    {
        $sql = 'SELECT rv.*, u.name AS user_name, u.role AS user_role, rt.stars
                FROM reviews rv
                JOIN users u ON u.id = rv.user_id
                LEFT JOIN ratings rt ON rt.review_id = rv.id
                WHERE rv.shop_id = :shop_id';
        if ($publishedOnly) {
            $sql .= " AND rv.status = 'published'";
        }
        $sql .= ' ORDER BY rv.created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute([':shop_id' => $shopId]);
        return $stmt->fetchAll();
    }

    public static function ratingBreakdown(int $shopId): array
    {
        $stmt = db()->prepare(
            "SELECT rt.stars, COUNT(*) AS total
             FROM ratings rt JOIN reviews rv ON rv.id = rt.review_id
             WHERE rt.shop_id = :shop_id AND rv.status = 'published'
             GROUP BY rt.stars"
        );
        $stmt->execute([':shop_id' => $shopId]);
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($stmt->fetchAll() as $row) {
            $breakdown[(int) $row['stars']] = (int) $row['total'];
        }
        return $breakdown;
    }

    public static function categories(): array
    {
        $stmt = db()->query(
            "SELECT c.*, COUNT(s.id) AS shop_count
             FROM shop_categories c
             LEFT JOIN shops s ON s.category_id = c.id AND s.status = 'approved'
             GROUP BY c.id
             ORDER BY c.name ASC"
        );
        return $stmt->fetchAll();
    }

    public static function stats(): array
    {
        $pdo = db();
        return [
            'shops' => (int) $pdo->query("SELECT COUNT(*) FROM shops s JOIN shop_owners o ON o.id=s.owner_id WHERE s.status='approved' AND o.approval_status='approved'")->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(*) FROM shop_categories')->fetchColumn(),
            'reviews' => (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status='published'")->fetchColumn(),
            'rating' => (float) ($pdo->query("SELECT ROUND(AVG(rt.stars),1) FROM ratings rt JOIN reviews rv ON rv.id=rt.review_id WHERE rv.status='published'")->fetchColumn() ?: 0),
            'customers' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
            'barangays' => (int) $pdo->query("SELECT COUNT(DISTINCT barangay) FROM shops WHERE status='approved'")->fetchColumn(),
        ];
    }

    public static function featured(int $limit = 3): array
    {
        $result = self::publicFilter(['featured' => true, 'sort' => 'rating'], 1, $limit);
        if (count($result['rows']) >= $limit) {
            return $result['rows'];
        }
        $fallback = self::publicFilter(['sort' => 'rating'], 1, $limit * 2);
        return array_slice($fallback['rows'], 0, $limit);
    }

    public static function latestReviews(int $limit = 3): array
    {
        $stmt = db()->prepare(
            "SELECT rv.*, u.name AS user_name, rt.stars, s.name AS shop_name, s.id AS shop_id, s.slug AS shop_slug,
                    (SELECT p.file_path FROM shop_photos p WHERE p.shop_id=s.id ORDER BY p.is_cover DESC, p.sort_order ASC LIMIT 1) AS cover_path
             FROM reviews rv
             JOIN users u ON u.id = rv.user_id
             LEFT JOIN ratings rt ON rt.review_id = rv.id
             JOIN shops s ON s.id = rv.shop_id
             JOIN shop_owners o ON o.id = s.owner_id
             WHERE rv.status = 'published' AND s.status = 'approved' AND o.approval_status = 'approved'
             ORDER BY rv.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function related(array $shop, int $limit = 3): array
    {
        $stmt = db()->prepare(
            self::SELECT . " WHERE s.category_id = :category AND s.id != :id AND " . self::PUBLIC_WHERE . '
             ORDER BY s.is_featured DESC, rating_avg DESC LIMIT :limit'
        );
        $stmt->bindValue(':category', (int) $shop['category_id'], \PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $shop['id'], \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return self::attachServices($stmt->fetchAll());
    }

    public static function ownerShops(int $ownerId): array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE s.owner_id = :owner_id ORDER BY s.created_at DESC');
        $stmt->execute([':owner_id' => $ownerId]);
        return self::attachServices($stmt->fetchAll());
    }
}
