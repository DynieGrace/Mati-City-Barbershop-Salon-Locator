<?php
declare(strict_types=1);

namespace App\Api\Auth;

use App\Api\ApiException;
use App\Api\ApiKeyFactory;
use App\Api\ApiRateLimiter;
use App\Api\ApiRequest;

/**
 * API-key authentication strategy. Keys are sent as:
 *
 *   Authorization: Bearer mati_...
 *
 * or:
 *
 *   X-API-Key: mati_...
 *
 * Only the SHA-256 hash is stored in the database.
 */
final class ApiKeyStrategy implements AuthStrategy
{
    public function name(): string
    {
        return 'api_key';
    }

    public function authenticate(): ?array
    {
        $raw = ApiRequest::header('Authorization');
        if ($raw !== null && $raw !== '') {
            if (!preg_match('/^Bearer\s+(.+)$/i', $raw, $matches)) {
                throw new ApiException(401, 'Use the Authorization header in the form: Bearer <api-key>.', [], [
                    'WWW-Authenticate' => 'Bearer',
                ]);
            }
            $raw = trim($matches[1]);
        } else {
            $raw = trim((string) ApiRequest::header('X-API-Key'));
        }

        if ($raw === '') {
            return null;
        }

        if (!str_starts_with($raw, 'mati_')) {
            throw new ApiException(401, 'Invalid API key.', [], ['WWW-Authenticate' => 'Bearer']);
        }

        $stmt = db()->prepare(
            "SELECT k.id AS key_id, k.user_id, k.name AS key_name, k.key_prefix, k.scopes,
                    k.last_used_at, k.expires_at, k.revoked_at, k.created_at AS key_created_at,
                    u.name, u.email, u.role, u.status, u.phone, u.last_login_at,
                    u.created_at AS user_created_at, u.updated_at AS user_updated_at
             FROM api_keys k
             JOIN users u ON u.id = k.user_id
             WHERE k.key_hash = :hash
             LIMIT 1"
        );
        $stmt->execute([':hash' => ApiKeyFactory::hashKey($raw)]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new ApiException(401, 'Invalid API key.', [], ['WWW-Authenticate' => 'Bearer']);
        }
        if ($row['revoked_at'] !== null) {
            throw new ApiException(401, 'This API key has been revoked.', [], ['WWW-Authenticate' => 'Bearer']);
        }
        if ($row['expires_at'] !== null && $row['expires_at'] <= now_utc()) {
            throw new ApiException(401, 'This API key has expired.', [], ['WWW-Authenticate' => 'Bearer']);
        }
        if ($row['status'] !== 'active') {
            throw new ApiException(401, 'The account linked to this API key is not active.', [], ['WWW-Authenticate' => 'Bearer']);
        }

        $rate = ApiRateLimiter::hit((int) $row['key_id']);
        foreach ($rate['headers'] as $name => $value) {
            if (!headers_sent()) {
                header($name . ': ' . $value);
            }
        }

        $stmt = db()->prepare('UPDATE api_keys SET last_used_at = :used WHERE id = :id');
        $stmt->execute([':used' => now_utc(), ':id' => (int) $row['key_id']]);

        return [
            'auth'   => 'api_key',
            'user'   => [
                'id'     => (int) $row['user_id'],
                'name'   => $row['name'],
                'email'  => $row['email'],
                'role'   => $row['role'],
                'status' => $row['status'],
                'phone'  => $row['phone'],
            ],
            'key'    => [
                'id'          => (int) $row['key_id'],
                'name'        => $row['key_name'],
                'prefix'      => $row['key_prefix'],
                'scopes'      => $row['scopes'],
                'last_used_at'=> $row['last_used_at'],
                'expires_at'  => $row['expires_at'],
            ],
            'scopes' => ApiKeyFactory::scopesFromDb((string) $row['scopes']),
        ];
    }
}
