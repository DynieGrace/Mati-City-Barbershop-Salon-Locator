<?php
declare(strict_types=1);

namespace App;

use App\Api\ApiException;
use App\Api\ApiResponse;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): self
    {
        return $this->add('PUT', $pattern, $handler);
    }

    public function patch(string $pattern, callable $handler): self
    {
        return $this->add('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): self
    {
        return $this->add('DELETE', $pattern, $handler);
    }

    public function options(string $pattern, callable $handler): self
    {
        return $this->add('OPTIONS', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable $handler): self
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '/') {
            $regex = '#^/$#';
        } else {
            $regex = preg_replace_callback(
                '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
                static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
                $normalized
            );
            $regex = '#^' . $regex . '/?$#';
        }

        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $normalized,
            'regex'   => $regex,
            'handler' => $handler,
        ];

        return $this;
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = parse_url((string) config('base_url', ''), PHP_URL_PATH) ?: '';
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            try {
                ($route['handler'])(...array_values($params));
            } catch (ApiException $e) {
                if (is_api_request()) {
                    ApiResponse::error(
                        $e->status(),
                        api_error_code($e->status()),
                        $e->getMessage(),
                        $e->details(),
                        $e->headers()
                    );
                }
                abort($e->status(), $e->getMessage());
            } catch (\Throwable $e) {
                error_log('Unhandled request error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
                if (is_api_request()) {
                    ApiResponse::error(500, 'internal_error', config('debug') ? $e->getMessage() : 'An unexpected error occurred.');
                }
                abort(500, config('debug') ? $e->getMessage() : 'An unexpected error occurred. Please try again.');
            }
            return;
        }

        if ($allowed !== []) {
            abort(405, 'The requested method is not allowed for this page.');
        }

        abort(404, 'The page you are looking for does not exist or has been moved.');
    }
}
