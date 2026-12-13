<?php
declare(strict_types=1);

namespace App\Api;

/**
 * Domain exception for API failures. Controllers throw this and the router
 * converts it into a consistent JSON error response.
 */
final class ApiException extends \RuntimeException
{
    public function __construct(
        private readonly int $status,
        string $message,
        private readonly array $details = [],
        private readonly array $headers = []
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function details(): array
    {
        return $this->details;
    }

    public function headers(): array
    {
        return $this->headers;
    }
}
