<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Store;

use Careminate\RateLimiting\Contract\RateLimitStoreInterface;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimitResult;

final class ArrayStore implements RateLimitStoreInterface
{
    /** @var array<string, array{count: int, expires: int}> */
    private array $rows = [];

    public function consume(string $key, RateLimit $limit, int $now): RateLimitResult
    {
        return CounterTable::consume($this->rows, $key, $limit, $now, 10000);
    }
}
