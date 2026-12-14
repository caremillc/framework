<?php

declare(strict_types=1);

namespace Careminate\RateLimiting;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Contract\GuardInterface;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\Exception\RateLimitExceededException;

final readonly class AuthenticationThrottle
{
    public function __construct(private RateLimiterInterface $limiter)
    {
    }

    public function authenticate(GuardInterface $guard, string $client, string $login, #[\SensitiveParameter] string $password): ?AuthenticatableInterface
    {
        $result = $this->limiter->consume('login:client:' . $client, new RateLimit(20, 300));
        if (!$result->allowed) {
            throw new RateLimitExceededException($result);
        }
        // Application login identifiers must use this same canonicalization.
        $login = strtolower(trim($login));
        if ($login === '' || strlen($login) > 254) {
            return null;
        }
        $result = $this->limiter->consume('login:account:' . $login, new RateLimit(5, 300));
        if (!$result->allowed) {
            throw new RateLimitExceededException($result);
        }
        return $guard->authenticate($login, $password);
    }
}
