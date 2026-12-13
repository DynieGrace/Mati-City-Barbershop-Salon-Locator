<?php
declare(strict_types=1);

namespace App\Api\Auth;

use App\Api\ApiRequest;

/**
 * Same-origin session strategy. It is intentionally read-only: browser
 * sessions rely on CSRF protection for state changes, while API writes should
 * use an explicit API key.
 */
final class SessionStrategy implements AuthStrategy
{
    public function name(): string
    {
        return 'session';
    }

    public function authenticate(): ?array
    {
        if (!in_array(ApiRequest::method(), ['GET', 'HEAD'], true)) {
            return null;
        }

        $user = current_user();
        if (!$user || $user['status'] !== 'active') {
            return null;
        }

        $scopes = match ($user['role']) {
            'admin' => array_keys(\App\Api\ApiKeyFactory::SCOPES),
            'owner' => ['shops:read', 'categories:read'],
            default => ['shops:read', 'categories:read'],
        };

        return [
            'auth'   => 'session',
            'user'   => [
                'id'     => (int) $user['id'],
                'name'   => $user['name'],
                'email'  => $user['email'],
                'role'   => $user['role'],
                'status' => $user['status'],
                'phone'  => $user['phone'] ?? null,
            ],
            'key'    => null,
            'scopes' => $scopes,
        ];
    }
}
