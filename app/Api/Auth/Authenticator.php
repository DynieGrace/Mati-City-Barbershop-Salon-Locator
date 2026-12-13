<?php
declare(strict_types=1);

namespace App\Api\Auth;

use App\Api\ApiException;

/**
 * Strategy context. It picks the first strategy that can authenticate the
 * request and exposes small scope/role guards used by the API controller.
 */
final class Authenticator
{
    /** @var array<int, AuthStrategy> */
    private array $strategies;

    public function __construct(?array $strategies = null)
    {
        $this->strategies = $strategies ?? [
            new ApiKeyStrategy(),
            new SessionStrategy(),
        ];
    }

    public function authenticate(): array
    {
        foreach ($this->strategies as $strategy) {
            $context = $strategy->authenticate();
            if ($context !== null) {
                return $context;
            }
        }

        throw new ApiException(
            401,
            'Authentication required. Send an API key in the Authorization or X-API-Key header.',
            [],
            ['WWW-Authenticate' => 'Bearer']
        );
    }

    public static function requireScope(array $context, string $scope): void
    {
        if (!in_array($scope, $context['scopes'] ?? [], true)) {
            throw new ApiException(403, 'This API key does not have the required scope: ' . $scope . '.');
        }
    }

    public static function requireRole(array $context, string ...$roles): void
    {
        if (!in_array($context['user']['role'] ?? '', $roles, true)) {
            throw new ApiException(403, 'Your account role cannot perform this action.');
        }
    }
}
