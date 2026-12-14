<?php

declare(strict_types=1);

namespace Careminate\Cache\Store;

use Careminate\Cache\CacheItem;
use Careminate\Cache\Contract\CacheStoreInterface;
use Careminate\Cache\Exception\CacheException;
use Closure;

final readonly class FileStore implements CacheStoreInterface
{
    private const MAX_BYTES = 16777216;
    private const MAX_ITEMS = 10000;
    private string $directory;

    public function __construct(string $directory)
    {
        $path = realpath($directory);
        if ($path === false || !is_dir($path) || is_link($directory)) {
            throw new CacheException('Cache directory must exist.');
        }
        $this->directory = $path;
    }

    public function read(string $key, int $now): ?CacheItem
    {
        return $this->locked(function () use ($key, $now): ?CacheItem {
            $rows = $this->load();
            $item = $rows[hash('sha256', $key)] ?? null;
            return $item !== null && !$item->expired($now) ? $item : null;
        });
    }

    public function write(string $key, CacheItem $item, int $now): bool
    {
        return $this->locked(function () use ($key, $item, $now): bool {
            $rows = $this->load();
            foreach ($rows as $hash => $existing) {
                if ($existing->expired($now)) {
                    unset($rows[$hash]);
                }
            }
            $rows[hash('sha256', $key)] = $item;
            if (count($rows) > self::MAX_ITEMS) {
                return false;
            }
            return $this->persist($rows);
        });
    }

    public function delete(string $key): bool
    {
        return $this->locked(function () use ($key): bool {
            $rows = $this->load();
            unset($rows[hash('sha256', $key)]);
            return $this->persist($rows);
        });
    }

    public function clear(): bool
    {
        return $this->locked(fn (): bool => $this->persist([]));
    }

    /**
     * @template T
     * @param Closure(): T $operation
     * @return T
     */
    private function locked(Closure $operation): mixed
    {
        $path = $this->directory . '/cache.lock';
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new CacheException('Invalid cache lock path.');
        }
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            throw new CacheException('Cannot open cache lock.');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new CacheException('Cannot lock cache.');
            }
            return $operation();
        } finally {
            fclose($handle);
        }
    }

    /** @return array<string, CacheItem> */
    private function load(): array
    {
        $path = $this->directory . '/cache.json';
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new CacheException('Invalid cache snapshot path.');
        }
        if (!file_exists($path)) {
            return [];
        }
        $data = @file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($data === false || strlen($data) > self::MAX_BYTES) {
            throw new CacheException('Cannot read cache snapshot.');
        }
        try {
            $decoded = json_decode($data, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new CacheException('Invalid cache snapshot.', 0, $exception);
        }
        if (!is_array($decoded) || count($decoded) > self::MAX_ITEMS) {
            throw new CacheException('Invalid cache snapshot.');
        }
        $rows = [];
        foreach ($decoded as $key => $row) {
            if (!is_string($key) || preg_match('/\A[0-9a-f]{64}\z/', $key) !== 1
                || !is_array($row) || !is_string($row['payload'] ?? null)
                || !array_key_exists('expires', $row)
                || ($row['expires'] !== null && !is_int($row['expires']))) {
                throw new CacheException('Invalid cache entry.');
            }
            $payload = base64_decode($row['payload'], true);
            if ($payload === false) {
                throw new CacheException('Invalid cache payload.');
            }
            $rows[$key] = new CacheItem($payload, $row['expires']);
        }
        return $rows;
    }

    /** @param array<string, CacheItem> $rows */
    private function persist(array $rows): bool
    {
        $data = [];
        foreach ($rows as $key => $item) {
            $data[$key] = ['payload' => base64_encode($item->payload), 'expires' => $item->expiresAt];
        }
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        if (strlen($json) > self::MAX_BYTES) {
            return false;
        }
        $path = $this->directory . '/cache.json';
        $temp = $this->directory . '/cache.tmp';
        clearstatcache(true, $temp);
        clearstatcache(true, $path);
        if (is_link($temp) || is_link($path)) {
            throw new CacheException('Invalid cache snapshot path.');
        }
        try {
            return @file_put_contents($temp, $json) === strlen($json) && @rename($temp, $path);
        } finally {
            if (is_file($temp) && !is_link($temp)) {
                @unlink($temp);
            }
        }
    }
}
