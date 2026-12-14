<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Store;

use Careminate\RateLimiting\Contract\RateLimitStoreInterface;
use Careminate\RateLimiting\Exception\RateLimitStorageException;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimitResult;

final readonly class FileStore implements RateLimitStoreInterface
{
    private string $directory;

    public function __construct(string $directory)
    {
        $resolved = realpath($directory);
        if ($resolved === false || !is_dir($resolved) || is_link($directory)) {
            throw new RateLimitStorageException('Rate limit directory must exist.');
        }
        $this->directory = $resolved;
    }

    public function consume(string $key, RateLimit $limit, int $now): RateLimitResult
    {
        $lockPath = $this->directory . '/counters.lock';
        $path = $this->directory . '/counters.json';
        if (is_link($lockPath) || is_link($path)) {
            throw new RateLimitStorageException('Invalid rate limit storage path.');
        }
        $lock = @fopen($lockPath, 'c+b');
        if ($lock === false) {
            throw new RateLimitStorageException('Cannot open rate limit lock.');
        }
        $temp = null;
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RateLimitStorageException('Cannot lock rate limit storage.');
            }
            clearstatcache(true, $path);
            $rows = [];
            if (file_exists($path)) {
                $json = @file_get_contents($path, false, null, 0, 2000001);
                if ($json === false || strlen($json) > 2000000) {
                    throw new RateLimitStorageException('Cannot read rate limit storage.');
                }
                $rows = CounterTable::decode($json);
            }
            $result = CounterTable::consume($rows, $key, $limit, $now, 10000);
            $json = json_encode($rows, JSON_THROW_ON_ERROR);
            $temp = $this->directory . '/counters.tmp';
            if (is_link($temp) || @file_put_contents($temp, $json) !== strlen($json) || !@rename($temp, $path)) {
                throw new RateLimitStorageException('Cannot persist rate limit storage.');
            }
            $temp = null;
            return $result;
        } catch (\JsonException $exception) {
            throw new RateLimitStorageException('Invalid rate limit storage.', 0, $exception);
        } finally {
            if ($temp !== null && !is_link($temp) && is_file($temp)) {
                @unlink($temp);
            }
            fclose($lock);
        }
    }
}
