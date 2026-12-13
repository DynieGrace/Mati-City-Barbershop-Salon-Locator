<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Structural helper: a small facade that keeps every API response in the same
 * shape. It is deliberately final and stateless.
 */
final class ApiResponse
{
    public static function success(mixed $data = null, array $meta = [], int $status = 200, array $headers = []): never
    {
        $payload = ['data' => $data];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }
        self::json($payload, $status, $headers);
    }

    public static function error(int $status, string $code, string $message, array $details = [], array $headers = []): never
    {
        self::json([
            'error' => [
                'code'    => $code,
                'message' => $message,
                'details' => $details,
            ],
        ], $status, $headers);
    }

    public static function json(array $payload, int $status = 200, array $headers = []): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            foreach ($headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function noContent(): never
    {
        if (!headers_sent()) {
            http_response_code(204);
            header('Cache-Control: no-store');
        }
        exit;
    }
}
