<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Small fixed-window rate limiter backed by SQLite. A request is counted only
 * after a valid API key has been recognised, so invalid keys cannot grow the
 * table indefinitely.
 */
final class ApiRateLimiter
{
    public static function hit(int $apiKeyId): array
    {
        $limit = max(1, (int) config('api_rate_limit', 120));
        $pdo = db();
        $windowStart = gmdate('Y-m-d H:i:s', time() - 60);

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM api_requests WHERE api_key_id = :key_id AND created_at >= :window_start'
        );
        $stmt->execute([':key_id' => $apiKeyId, ':window_start' => $windowStart]);
        $used = (int) $stmt->fetchColumn();

        $headers = [
            'X-RateLimit-Limit'     => (string) $limit,
            'X-RateLimit-Remaining' => (string) max(0, $limit - $used),
            'X-RateLimit-Window'    => '60',
        ];

        if ($used >= $limit) {
            throw new ApiException(
                429,
                'API rate limit exceeded. Please wait before retrying.',
                ['limit' => $limit, 'window_seconds' => 60],
                $headers + ['Retry-After' => '60']
            );
        }

        $stmt = $pdo->prepare(
            'INSERT INTO api_requests (api_key_id, method, path, ip, created_at)
             VALUES (:key_id, :method, :path, :ip, :created)'
        );
        $stmt->execute([
            ':key_id'  => $apiKeyId,
            ':method'  => substr(ApiRequest::method(), 0, 10),
            ':path'    => substr(ApiRequest::path(), 0, 500),
            ':ip'      => ApiRequest::clientIp(),
            ':created' => now_utc(),
        ]);

        // Opportunistic cleanup keeps the request log bounded.
        if (random_int(1, 100) === 1) {
            $pdo->exec("DELETE FROM api_requests WHERE created_at < datetime('now', '-1 day')");
        }

        return [
            'allowed'   => true,
            'limit'     => $limit,
            'remaining' => max(0, $limit - $used - 1),
            'headers'   => $headers + ['X-RateLimit-Remaining' => (string) max(0, $limit - $used - 1)],
        ];
    }
}
