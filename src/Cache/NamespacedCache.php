<?php

declare(strict_types=1);

namespace Careminate\Cache;

use Careminate\Cache\Contract\CacheInterface;
use Careminate\Cache\Exception\InvalidCacheKeyException;
use Closure;
use DateInterval;

/** Exact-key scoped view; deliberately exposes no global clear(). */
final readonly class NamespacedCache
{
    public function __construct(private CacheInterface $cache, private string $namespace)
    {
        self::validate($namespace);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->cache->get($this->key($key), $default);
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        return $this->cache->set($this->key($key), $value, $ttl);
    }

    public function has(string $key): bool
    {
        return $this->cache->has($this->key($key));
    }

    public function delete(string $key): bool
    {
        return $this->cache->delete($this->key($key));
    }

    /** @param Closure(): mixed $compute */
    public function remember(string $key, Closure $compute, null|int|DateInterval $ttl = null): mixed
    {
        return $this->cache->remember($this->key($key), $compute, $ttl);
    }

    private function key(string $key): string
    {
        self::validate($key);
        return hash('sha256', "Careminate/cache/scope/v1\0" . $this->namespace . "\0" . $key);
    }

    private static function validate(string $value): void
    {
        if (preg_match('/\A[A-Za-z0-9_.]{1,64}\z/', $value) !== 1) {
            throw new InvalidCacheKeyException('Invalid namespace or cache key.');
        }
    }
}
