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
        clearstatcache(true, $directory);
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
        clearstatcache(true, $this->directory);
        if (is_link($this->directory) || realpath($this->directory) !== $this->directory || !is_dir($this->directory)) {
            throw new CacheException('Cache directory is unavailable.');
        }
        $path = $this->directory . '/cache.lock';
        self::assertRegularOrMissing($path);
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            throw new CacheException('Cannot open cache lock.');
        }
        try {
            $stat = fstat($handle);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] > 1) {
                throw new CacheException('Invalid cache lock file.');
            }
            if (!flock($handle, LOCK_EX)) {
                throw new CacheException('Cannot lock cache.');
            }
            if (PHP_OS_FAMILY !== 'Windows' && !@chmod($path, 0600)) {
                throw new CacheException('Cannot restrict cache lock permissions.');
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
        self::assertRegularOrMissing($path);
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
        self::assertRegularOrMissing($path);
        $temp = $this->directory . '/cache-' . bin2hex(random_bytes(16)) . '.tmp';
        $handle = @fopen($temp, 'x+b');
        if ($handle === false) {
            return false;
        }
        try {
            if (PHP_OS_FAMILY !== 'Windows' && !@chmod($temp, 0600)) {
                return false;
            }
            $length = strlen($json);
            $offset = 0;
            while ($offset < $length) {
                $written = @fwrite($handle, substr($json, $offset, 65536));
                if ($written === false || $written === 0) {
                    return false;
                }
                $offset += $written;
            }
            if (!fflush($handle)) {
                return false;
            }
            $closed = fclose($handle);
            $handle = null;
            if (!$closed) {
                return false;
            }
            self::assertRegularOrMissing($path);
            return @rename($temp, $path);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_file($temp) && !is_link($temp)) {
                @unlink($temp);
            }
        }
    }

    private static function assertRegularOrMissing(string $path): void
    {
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new CacheException('Invalid cache file path.');
        }
        if (file_exists($path)) {
            $stat = @lstat($path);
            if ($stat === false || ($stat['mode'] & 0170000) !== 0100000 || $stat['nlink'] > 1) {
                throw new CacheException('Invalid cache file path.');
            }
        }
    }
}
