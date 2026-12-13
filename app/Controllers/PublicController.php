<?php
declare(strict_types=1);

namespace App\Controllers;

use App\ShopRepository;

final class PublicController
{
    public static function home(): void
    {
        $stats = ShopRepository::stats();
        $featured = ShopRepository::featured(3);
        $categories = ShopRepository::categories();
        $latest = ShopRepository::publicFilter(['sort' => 'newest'], 1, 6)['rows'];
        $reviews = ShopRepository::latestReviews(3);
        $mapShops = ShopRepository::allPublic();

        view('public/home', [
            'pageTitle'    => config('name'),
            'bodyClass'    => 'page-home',
            'stats'        => $stats,
            'featured'     => $featured,
            'categories'   => $categories,
            'latest'       => $latest,
            'reviews'      => $reviews,
            'mapShops'     => $mapShops,
        ]);
    }

    public static function directory(): void
    {
        $filters = [
            'q'        => (string) query('q'),
            'category' => (int) query('category', 0),
            'kind'     => (string) query('kind'),
            'barangay' => (string) query('barangay'),
            'service'  => (string) query('service'),
            'sort'     => (string) query('sort', 'newest'),
        ];

        $lat = query('lat');
        $lng = query('lng');
        $radius = query('radius');
        if (is_numeric($lat) && is_numeric($lng)) {
            $filters['lat'] = (float) $lat;
            $filters['lng'] = (float) $lng;
            if (is_numeric($radius) && (float) $radius > 0) {
                $filters['radius'] = (float) $radius;
            }
            $filters['sort'] = 'distance';
        }

        $page = max(1, (int) query('page', 1));
        $result = ShopRepository::publicFilter($filters, $page, (int) config('per_page'));

        view('public/directory', [
            'pageTitle'  => 'Shop Directory — ' . config('name'),
            'bodyClass'  => 'page-directory',
            'shops'      => $result['rows'],
            'pagination' => $result['pagination'],
            'categories' => ShopRepository::categories(),
            'barangays'  => mati_barangays(),
            'filters'    => $filters,
            'nearMode'   => isset($filters['lat']),
        ]);
    }

    public static function shop(string $id): void
    {
        $shopId = (int) $id;
        $shop = ShopRepository::find($shopId);
        if (!$shop) {
            abort(404, 'That shop could not be found.');
        }

        $isPublic = $shop['status'] === 'approved' && $shop['owner_approval'] === 'approved';
        if (!$isPublic && !can_manage_shop($shop)) {
            abort(404, 'That shop is not available to the public.');
        }

        $photos = ShopRepository::photos($shopId);
        $services = ShopRepository::services($shopId, true);
        $reviews = ShopRepository::reviews($shopId, true);
        $breakdown = ShopRepository::ratingBreakdown($shopId);
        $related = $isPublic ? ShopRepository::related($shop, 3) : [];

        $user = current_user();
        $myReview = null;
        if ($user && $user['role'] === 'customer') {
            $stmt = db()->prepare(
                'SELECT rv.*, rt.stars FROM reviews rv LEFT JOIN ratings rt ON rt.review_id = rv.id
                 WHERE rv.shop_id = :shop_id AND rv.user_id = :user_id LIMIT 1'
            );
            $stmt->execute([':shop_id' => $shopId, ':user_id' => (int) $user['id']]);
            $myReview = $stmt->fetch() ?: null;
        }

        $openState = shop_open_state($shop['operating_hours']);

        view('public/shop', [
            'pageTitle'   => $shop['name'] . ' — ' . config('name'),
            'bodyClass'   => 'page-shop',
            'shop'        => $shop,
            'photos'      => $photos,
            'services'    => $services,
            'reviews'     => $reviews,
            'breakdown'   => $breakdown,
            'related'     => $related,
            'isPublic'    => $isPublic,
            'openState'   => $openState,
            'myReview'    => $myReview,
        ]);
    }

    public static function storeReview(string $id): void
    {
        require_role('customer');
        require_csrf();

        $shopId = (int) $id;
        $shop = ShopRepository::findPublic($shopId);
        if (!$shop) {
            abort(404, 'That shop is not available for reviews.');
        }

        $rating = (int) post('rating', 0);
        $title = (string) post('title');
        $body = (string) post('body');

        $errors = [];
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Choose a star rating from 1 to 5.';
        }
        if (mb_strlen($title) > 120) {
            $errors['title'] = 'Keep the title under 120 characters.';
        }
        if (mb_strlen($body) < 10) {
            $errors['body'] = 'Please write at least 10 characters about your experience.';
        }
        if (mb_strlen($body) > 2000) {
            $errors['body'] = 'Reviews must be 2,000 characters or fewer.';
        }

        if ($errors !== []) {
            foreach ($errors as $message) {
                flash('error', $message);
            }
            redirect('/shop/' . $shopId . '#reviews');
        }

        $user = current_user();
        $userId = (int) $user['id'];
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id FROM reviews WHERE shop_id = :shop_id AND user_id = :user_id LIMIT 1');
            $stmt->execute([':shop_id' => $shopId, ':user_id' => $userId]);
            $existing = $stmt->fetchColumn();

            if ($existing) {
                $reviewId = (int) $existing;
                $stmt = $pdo->prepare(
                    'UPDATE reviews SET title = :title, body = :body, updated_at = :updated
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':title'   => $title !== '' ? $title : null,
                    ':body'    => $body,
                    ':updated' => now_utc(),
                    ':id'      => $reviewId,
                ]);

                $stmt = $pdo->prepare(
                    'UPDATE ratings SET stars = :stars, updated_at = :updated WHERE review_id = :review_id'
                );
                $stmt->execute([
                    ':stars'     => $rating,
                    ':updated'   => now_utc(),
                    ':review_id' => $reviewId,
                ]);
                flash('success', 'Your review has been updated. Thank you!');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO reviews (shop_id, user_id, title, body, status, created_at, updated_at)
                     VALUES (:shop_id, :user_id, :title, :body, :status, :created, :updated)'
                );
                $stmt->execute([
                    ':shop_id' => $shopId,
                    ':user_id' => $userId,
                    ':title'   => $title !== '' ? $title : null,
                    ':body'    => $body,
                    ':status'  => 'published',
                    ':created' => now_utc(),
                    ':updated' => now_utc(),
                ]);
                $reviewId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    'INSERT INTO ratings (shop_id, user_id, review_id, stars, created_at, updated_at)
                     VALUES (:shop_id, :user_id, :review_id, :stars, :created, :updated)'
                );
                $stmt->execute([
                    ':shop_id'   => $shopId,
                    ':user_id'   => $userId,
                    ':review_id' => $reviewId,
                    ':stars'     => $rating,
                    ':created'   => now_utc(),
                    ':updated'   => now_utc(),
                ]);
                flash('success', 'Thank you! Your review is now live.');
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Review save failed: ' . $e->getMessage());
            flash('error', 'Your review could not be saved. Please try again.');
        }

        redirect('/shop/' . $shopId . '#reviews');
    }

    public static function map(): void
    {
        view('public/map', [
            'pageTitle'  => 'City Map — ' . config('name'),
            'bodyClass'  => 'page-map',
            'shops'      => ShopRepository::allPublic(),
            'categories' => ShopRepository::categories(),
            'stats'      => ShopRepository::stats(),
        ]);
    }

    public static function about(): void
    {
        view('public/about', [
            'pageTitle' => 'About — ' . config('name'),
            'bodyClass' => 'page-about',
            'stats'     => ShopRepository::stats(),
        ]);
    }

    public static function apiShops(): void
    {
        $filters = [
            'q'    => (string) query('q'),
            'kind' => (string) query('kind'),
        ];
        $shops = ShopRepository::allPublic($filters);

        $data = array_map(static function (array $shop): array {
            return [
                'id'           => (int) $shop['id'],
                'name'         => $shop['name'],
                'slug'         => $shop['slug'],
                'kind'         => $shop['category_kind'],
                'category'     => $shop['category_name'],
                'address'      => $shop['address'],
                'barangay'     => $shop['barangay'],
                'contact'      => $shop['contact_number'],
                'lat'          => (float) $shop['latitude'],
                'lng'          => (float) $shop['longitude'],
                'rating'       => $shop['rating_avg'] !== null ? (float) $shop['rating_avg'] : null,
                'review_count' => (int) $shop['review_count'],
                'min_price'    => $shop['min_price'] !== null ? (float) $shop['min_price'] : null,
                'cover'        => shop_cover($shop['cover_path']),
                'open'         => shop_open_state($shop['operating_hours']),
                'services'     => $shop['services_preview'],
                'url'          => shop_url($shop),
            ];
        }, $shops);

        header('Cache-Control: public, max-age=60');
        json_response(['shops' => $data, 'count' => count($data)]);
    }
}
