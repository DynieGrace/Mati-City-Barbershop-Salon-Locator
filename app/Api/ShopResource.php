<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Structural design pattern: Adapter (resource presenter).
 *
 * Database rows are adapted into a stable, public API representation. Internal
 * columns (owner e-mail, approval bookkeeping, filesystem paths, etc.) are
 * intentionally not leaked.
 */
final class ShopResource
{
    public static function shop(array $shop, array $services = [], array $photos = []): array
    {
        $hours = json_decode((string) ($shop['operating_hours'] ?? '{}'), true);
        if (!is_array($hours)) {
            $hours = [];
        }

        $serviceRows = $services !== [] ? $services : ($shop['services'] ?? []);
        $serviceData = [];
        foreach ($serviceRows as $service) {
            $serviceData[] = [
                'id'               => (int) $service['id'],
                'name'             => $service['name'],
                'description'      => $service['description'] ?? null,
                'price'            => isset($service['price']) ? (float) $service['price'] : null,
                'duration_minutes' => isset($service['duration_minutes']) ? (int) $service['duration_minutes'] : null,
                'is_active'        => isset($service['is_active']) ? (bool) $service['is_active'] : true,
            ];
        }

        $photoData = [];
        foreach ($photos as $photo) {
            $photoData[] = [
                'id'        => (int) $photo['id'],
                'url'       => photo_url($photo['file_path']),
                'caption'   => $photo['caption'],
                'is_cover'  => (bool) $photo['is_cover'],
                'sort_order'=> (int) $photo['sort_order'],
            ];
        }

        return [
            'id'          => (int) $shop['id'],
            'name'        => $shop['name'],
            'slug'        => $shop['slug'],
            'status'      => $shop['status'],
            'description' => $shop['description'],
            'category'    => [
                'id'   => (int) $shop['category_id'],
                'name' => $shop['category_name'],
                'slug' => $shop['category_slug'],
                'kind' => $shop['category_kind'],
                'icon' => $shop['category_icon'],
            ],
            'owner'       => [
                'id'   => (int) $shop['owner_id'],
                'name' => $shop['owner_name'] ?? null,
            ],
            'location'    => [
                'latitude'  => isset($shop['latitude']) ? (float) $shop['latitude'] : null,
                'longitude' => isset($shop['longitude']) ? (float) $shop['longitude'] : null,
                'landmark'  => $shop['landmark'] ?? null,
            ],
            'address'     => $shop['address'],
            'barangay'    => $shop['barangay'],
            'contact_number' => $shop['contact_number'],
            'price_range' => $shop['price_range'],
            'chairs'      => (int) $shop['chairs'],
            'stations'    => (int) $shop['stations'],
            'capacity'    => (int) $shop['capacity'],
            'hours'       => $hours,
            'featured'    => (bool) $shop['is_featured'],
            'rating'      => [
                'average' => $shop['rating_avg'] !== null ? (float) $shop['rating_avg'] : null,
                'count'   => (int) ($shop['review_count'] ?? 0),
            ],
            'cover_url'   => isset($shop['cover_path']) ? photo_url($shop['cover_path']) : photo_url(null),
            'services'    => $serviceData,
            'photos'      => $photoData,
            'url'         => shop_url($shop),
            'created_at'  => $shop['created_at'] ?? null,
            'updated_at'  => $shop['updated_at'] ?? null,
        ];
    }

    public static function collection(array $shops): array
    {
        return array_map(static fn (array $shop): array => self::shop($shop), $shops);
    }

    public static function category(array $category): array
    {
        return [
            'id'          => (int) $category['id'],
            'name'        => $category['name'],
            'slug'        => $category['slug'],
            'kind'        => $category['kind'],
            'icon'        => $category['icon'],
            'description' => $category['description'] ?? null,
            'shop_count'  => isset($category['shop_count']) ? (int) $category['shop_count'] : null,
        ];
    }
}
