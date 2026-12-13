<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Api\ApiException;
use App\Api\ApiRequest;
use App\Api\ApiResponse;
use App\Api\Auth\Authenticator;
use App\Api\ShopResource;
use App\ShopInput;
use App\ShopRepository;
use App\ShopWriter;

/**
 * JSON API v1. Authentication is handled by the Strategy context in
 * App\Api\Auth\Authenticator (API key, with read-only session fallback).
 */
final class ApiController
{
    public static function health(): void
    {
        ApiResponse::success([
            'status'  => 'ok',
            'name'    => config('name'),
            'version' => '1.0',
            'time'    => now_utc(),
        ]);
    }

    public static function me(): void
    {
        $context = self::authenticate();
        ApiResponse::success([
            'user'   => $context['user'],
            'auth'   => $context['auth'],
            'scopes' => $context['scopes'],
            'key'    => $context['key'],
        ]);
    }

    public static function categories(): void
    {
        self::authenticate('categories:read');
        $categories = array_map(
            static fn (array $category): array => ShopResource::category($category),
            ShopRepository::categories()
        );
        ApiResponse::success($categories);
    }

    public static function listShops(): void
    {
        $context = self::authenticate('shops:read');
        $role = $context['user']['role'];
        $ownerId = null;
        $visibility = 'public';

        if ($role === 'admin') {
            $visibility = 'all';
        } elseif ($role === 'owner') {
            $owner = owner_profile((int) $context['user']['id']);
            if ($owner !== null) {
                $visibility = 'owner';
                $ownerId = (int) $owner['id'];
            }
        }

        $page = max(1, (int) ApiRequest::query('page', 1));
        $perPage = min(50, max(1, (int) ApiRequest::query('per_page', 12)));
        $filters = [
            'q'        => (string) ApiRequest::query('q', ''),
            'category' => (int) ApiRequest::query('category', 0),
            'kind'     => (string) ApiRequest::query('kind', ''),
            'barangay' => (string) ApiRequest::query('barangay', ''),
            'featured' => filter_var(ApiRequest::query('featured', false), FILTER_VALIDATE_BOOLEAN),
            'status'   => (string) ApiRequest::query('status', ''),
            'sort'     => (string) ApiRequest::query('sort', 'newest'),
        ];

        $result = ShopRepository::apiList($filters, $page, $perPage, $visibility, $ownerId);
        ApiResponse::success(ShopResource::collection($result['rows']), [
            'pagination' => [
                'page'     => $result['pagination']['page'],
                'per_page' => $result['pagination']['per_page'],
                'total'    => $result['pagination']['total'],
                'pages'    => $result['pagination']['pages'],
            ],
            'filters' => $filters,
            'visibility' => $visibility,
        ]);
    }

    public static function showShop(string $id): void
    {
        $context = self::authenticate('shops:read');
        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            throw new ApiException(404, 'Shop not found.');
        }

        $publicShop = ShopRepository::findPublic((int) $id);
        $isAdmin = $context['user']['role'] === 'admin';
        $isOwner = false;
        if ($context['user']['role'] === 'owner') {
            $owner = owner_profile((int) $context['user']['id']);
            $isOwner = $owner !== null && (int) $owner['id'] === (int) $shop['owner_id'];
        }
        if (!$publicShop && !$isAdmin && !$isOwner) {
            throw new ApiException(404, 'Shop not found.');
        }

        $details = ShopResource::shop(
            $shop,
            ShopRepository::services((int) $shop['id']),
            ShopRepository::photos((int) $shop['id'])
        );
        ApiResponse::success($details);
    }

    public static function createShop(): void
    {
        $context = self::authenticate('shops:write');
        Authenticator::requireRole($context, 'owner', 'admin');

        $input = ShopInput::fromArray(ApiRequest::all());
        $isAdmin = $context['user']['role'] === 'admin';
        $owner = null;

        if ($isAdmin) {
            $input['owner_id'] = (int) ($input['owner_id'] ?: 0);
            $input['status'] = $input['status'] !== '' ? $input['status'] : 'pending';
            $errors = ShopInput::validate($input, true);
            $ownerId = (int) $input['owner_id'];
            $status = $input['status'];
            $approvedBy = (int) $context['user']['id'];
        } else {
            $owner = owner_profile((int) $context['user']['id']);
            if ($owner === null) {
                throw new ApiException(403, 'No shop-owner profile is linked to this account.');
            }
            $input['owner_id'] = (int) $owner['id'];
            $input['status'] = 'pending';
            $errors = ShopInput::validate($input);
            $ownerId = (int) $owner['id'];
            $status = 'pending';
            $approvedBy = null;
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Validation failed.', $errors);
        }

        $shopId = ShopWriter::create($input, $ownerId, $status, $approvedBy);
        $shop = ShopRepository::find($shopId);
        ApiResponse::success(
            ShopResource::shop($shop, ShopRepository::services($shopId), ShopRepository::photos($shopId)),
            [],
            201,
            ['Location' => url('/api/v1/shops/' . $shopId)]
        );
    }

    public static function updateShop(string $id): void
    {
        $context = self::authenticate('shops:write');
        Authenticator::requireRole($context, 'owner', 'admin');

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            throw new ApiException(404, 'Shop not found.');
        }

        $isAdmin = $context['user']['role'] === 'admin';
        $owner = null;
        if (!$isAdmin) {
            $owner = owner_profile((int) $context['user']['id']);
            if ($owner === null || (int) $owner['id'] !== (int) $shop['owner_id']) {
                throw new ApiException(403, 'You can only update your own shop.');
            }
        }

        $input = ShopInput::fromArray(ApiRequest::all());
        $rejection = (string) ($input['rejection_reason'] ?? '');
        if ($isAdmin) {
            $input['owner_id'] = (int) ($input['owner_id'] ?: $shop['owner_id']);
            $input['status'] = $input['status'] !== '' ? $input['status'] : 'pending';
            $errors = ShopInput::validate($input, true);
        } else {
            $input['owner_id'] = (int) $owner['id'];
            $errors = ShopInput::validate($input);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Validation failed.', $errors);
        }

        ShopWriter::update(
            (int) $shop['id'],
            $input,
            $isAdmin,
            (int) $context['user']['id'],
            $isAdmin ? null : (int) $owner['id'],
            $rejection
        );

        $updated = ShopRepository::find((int) $shop['id']);
        ApiResponse::success(
            ShopResource::shop($updated, ShopRepository::services((int) $shop['id']), ShopRepository::photos((int) $shop['id']))
        );
    }

    public static function deleteShop(string $id): void
    {
        $context = self::authenticate('shops:delete');
        Authenticator::requireRole($context, 'owner', 'admin');

        $shop = ShopRepository::find((int) $id);
        if (!$shop) {
            throw new ApiException(404, 'Shop not found.');
        }

        if ($context['user']['role'] !== 'admin') {
            $owner = owner_profile((int) $context['user']['id']);
            if ($owner === null || (int) $owner['id'] !== (int) $shop['owner_id']) {
                throw new ApiException(403, 'You can only delete your own shop.');
            }
        }

        ShopWriter::delete($shop);
        ApiResponse::noContent();
    }

    private static function authenticate(?string $scope = null): array
    {
        $context = (new Authenticator())->authenticate();
        if ($scope !== null) {
            Authenticator::requireScope($context, $scope);
        }
        return $context;
    }
}
