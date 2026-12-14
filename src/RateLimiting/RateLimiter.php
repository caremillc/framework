<?php

declare(strict_types=1);

namespace Careminate\RateLimiting;

use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\Contract\RateLimitStoreInterface;

final readonly class RateLimiter implements RateLimiterInterface
{
    /** @param (\Closure(): int)|null $clock */
    public function __construct(private RateLimitStoreInterface $store, private ?\Closure $clock = null)
    {
    }

    public function consume(string $key, RateLimit $limit): RateLimitResult
    {
        if ($key === '' || strlen($key) > 1024) {
            throw new \InvalidArgumentException('Invalid rate limit key.');
        }

        $now = $this->clock === null ? time() : ($this->clock)();

        if ($now < 0 || $now > PHP_INT_MAX - 86400) {
            throw new \InvalidArgumentException('Invalid clock value.');
        }

        return $this->store->consume(hash('sha256', $key . ':' . $limit->attempts . ':' . $limit->seconds), $limit, $now);
    }
}
