<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Creational design pattern: Factory Method.
 *
 * A single place knows how API credentials are generated, hashed and stored.
 * The raw key is returned only once; the database stores a SHA-256 hash.
 */
final class ApiKeyFactory
{
    public const SCOPES = [
        'shops:read'      => 'Read shops and services',
        'shops:write'     => 'Create and update shops',
        'shops:delete'    => 'Delete shops',
        'categories:read' => 'Read shop categories',
    ];

    /** @return array{raw:string,id:int,prefix:string,scopes:array<int,string>} */
    public static function create(int $userId, string $name, array $scopes, ?string $expiresAt = null): array
    {
        $raw = 'mati_' . bin2hex(random_bytes(24));
        $prefix = substr($raw, 0, 14);
        $scopes = self::normaliseScopes($scopes);
        if ($scopes === []) {
            $scopes = ['shops:read'];
        }

        $stmt = db()->prepare(
            'INSERT INTO api_keys (user_id, name, key_prefix, key_hash, scopes, expires_at, created_at)
             VALUES (:user_id, :name, :prefix, :hash, :scopes, :expires, :created)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':name'    => mb_substr(trim($name), 0, 100),
            ':prefix'  => $prefix,
            ':hash'    => self::hashKey($raw),
            ':scopes'  => implode(',', $scopes),
            ':expires' => $expiresAt,
            ':created' => now_utc(),
        ]);

        return [
            'raw'    => $raw,
            'id'     => (int) db()->lastInsertId(),
            'prefix' => $prefix,
            'scopes' => $scopes,
        ];
    }

    public static function hashKey(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public static function normaliseScopes(array $scopes): array
    {
        $allowed = array_keys(self::SCOPES);
        $scopes = array_values(array_unique(array_map('strval', $scopes)));
        return array_values(array_intersect($scopes, $allowed));
    }

    public static function scopesFromDb(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
