<?php

declare(strict_types=1);

namespace Careminate\Cache;

use Careminate\Cache\Contract\CacheInterface;
use Careminate\Cache\Contract\CacheStoreInterface;
use Careminate\Cache\Exception\CacheException;
use Careminate\Cache\Exception\InvalidCacheKeyException;
use Closure;
use DateInterval;
use DateTimeImmutable;

final readonly class Cache implements CacheInterface
{
    /** @var Closure(): int */
    private Closure $clock;

    /** @param (Closure(): int)|null $clock */
    public function __construct(private CacheStoreInterface $store, ?Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->read($key);
        if ($item === null) {
            return $default;
        }
        try {
            $value = @unserialize($item->payload);
            return $value === false && $item->payload !== 'b:0;' ? $default : $value;
        } catch (\Throwable) {
            return $default;
        }
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        self::validateKey($key);
        $now = ($this->clock)();
        $expires = $this->expiration($ttl, $now);
        if ($expires !== null && $expires <= $now) {
            return $this->delete($key);
        }
        if (is_resource($value)) {
            return false;
        }
        try {
            $payload = serialize($value);
        } catch (\Throwable) {
            return false;
        }
        try {
            return $this->store->write($key, new CacheItem($payload, $expires), $now);
        } catch (CacheException) {
            return false;
        }
    }

    public function delete(string $key): bool
    {
        self::validateKey($key);
        try {
            return $this->store->delete($key);
        } catch (CacheException) {
            return false;
        }
    }

    public function clear(): bool
    {
        try {
            return $this->store->clear();
        } catch (CacheException) {
            return false;
        }
    }

    /**
     * @param iterable<mixed> $keys
     * @return array<array-key, mixed>
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($this->keys($keys) as $key) {
            $result[$key] = $this->get($key, $default);
        }
        return $result;
    }

    /** @param iterable<mixed, mixed> $values */
    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
    {
        $entries = [];
        foreach ($values as $key => $value) {
            if (!is_string($key) && !is_int($key)) {
                throw new InvalidCacheKeyException('Invalid cache key type.');
            }
            $key = (string) $key;
            self::validateKey($key);
            $entries[] = [$key, $value];
        }
        $success = true;
        foreach ($entries as [$key, $value]) {
            $success = $this->set($key, $value, $ttl) && $success;
        }
        return $success;
    }

    /** @param iterable<mixed> $keys */
    public function deleteMultiple(iterable $keys): bool
    {
        $success = true;
        foreach ($this->keys($keys) as $key) {
            $success = $this->delete($key) && $success;
        }
        return $success;
    }

    public function has(string $key): bool
    {
        return $this->read($key) !== null;
    }

    /** @param Closure(): mixed $compute */
    public function remember(string $key, Closure $compute, null|int|DateInterval $ttl = null): mixed
    {
        $miss = new \stdClass();
        $value = $this->get($key, $miss);
        if ($value !== $miss) {
            return $value;
        }
        $value = $compute();
        $this->set($key, $value, $ttl);
        return $value;
    }

    private function read(string $key): ?CacheItem
    {
        self::validateKey($key);
        try {
            return $this->store->read($key, ($this->clock)());
        } catch (CacheException) {
            return null;
        }
    }

    private static function validateKey(string $key): void
    {
        if (preg_match('/\A[A-Za-z0-9_.]{1,64}\z/', $key) !== 1) {
            throw new InvalidCacheKeyException('Invalid cache key.');
        }
    }

    /**
     * @param iterable<mixed> $keys
     * @return list<string>
     */
    private function keys(iterable $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            if (!is_string($key)) {
                throw new InvalidCacheKeyException('Cache keys must be strings.');
            }
            self::validateKey($key);
            $result[] = $key;
        }
        return $result;
    }

    private function expiration(null|int|DateInterval $ttl, int $now): ?int
    {
        if ($ttl === null) {
            return null;
        }
        if ($ttl instanceof DateInterval) {
            return (new DateTimeImmutable('@' . $now))->add($ttl)->getTimestamp();
        }
        if ($ttl <= 0) {
            return $now;
        }
        return $now > PHP_INT_MAX - $ttl ? PHP_INT_MAX : $now + $ttl;
    }
}
