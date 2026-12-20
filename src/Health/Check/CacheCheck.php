<?php

declare(strict_types=1);

namespace Careminate\Health\Check;

use Careminate\Cache\Contract\CacheInterface;
use Careminate\Health\Contract\HealthCheckInterface;

final readonly class CacheCheck implements HealthCheckInterface
{
    public function __construct(private CacheInterface $cache)
    {
    }
    public function check(): bool
    {
        $key = 'health.' . bin2hex(random_bytes(16));
        $value = bin2hex(random_bytes(16));
        $passed = false;
        try {
            $passed = $this->cache->set($key, $value, 30) && $this->cache->get($key) === $value;
        } finally {
            $deleted = $this->cache->delete($key);
        }
        return $passed && $deleted;
    }
}
