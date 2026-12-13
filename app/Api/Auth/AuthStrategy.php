<?php
declare(strict_types=1);

namespace App\Api\Auth;

/**
 * Behavioral design pattern: Strategy.
 *
 * Each authentication mechanism implements the same contract, so the
 * Authenticator can try API keys, then same-origin sessions, without knowing
 * the details of either.
 */
interface AuthStrategy
{
    /** @return array{user:array,key:?array,scopes:array<int,string>,auth:string}|null */
    public function authenticate(): ?array;

    public function name(): string;
}
