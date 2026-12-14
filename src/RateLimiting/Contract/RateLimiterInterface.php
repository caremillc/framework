<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Contract;

use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimitResult;

interface RateLimiterInterface
{
    public function consume(string $key, RateLimit $limit): RateLimitResult;
}
