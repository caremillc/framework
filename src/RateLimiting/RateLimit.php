<?php

declare(strict_types=1);

namespace Careminate\RateLimiting;

final readonly class RateLimit
{
    public function __construct(public int $attempts, public int $seconds)
    {
        if ($attempts < 1 || $attempts > 1000000 || $seconds < 1 || $seconds > 86400) {
            throw new \InvalidArgumentException('Invalid rate limit.');
        }
    }
}
