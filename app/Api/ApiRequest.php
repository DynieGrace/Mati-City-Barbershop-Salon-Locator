<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Reads API input from JSON, form data and headers. JSON bodies are decoded
 * once per request and merged over any form fields.
 */
final class ApiRequest
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        return (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    }

    public static function all(): array
    {
        static $data = null;
        if (is_array($data)) {
            return $data;
        }

        $data = $_POST;
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    throw new ApiException(400, 'Invalid JSON body. Expected a JSON object.');
                }
                $data = array_replace($data, $decoded);
            }
        }

        return $data;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $_SERVER[$key] ?? null;
        if ($value !== null) {
            return trim((string) $value);
        }

        // Some FastCGI configurations expose Authorization this way.
        if (strcasecmp($name, 'Authorization') === 0) {
            $value = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $_SERVER['Authorization'] ?? null;
            return $value !== null ? trim((string) $value) : null;
        }

        return null;
    }

    public static function clientIp(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        return $ip ? substr((string) $ip, 0, 45) : null;
    }
}
