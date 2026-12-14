<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Store;

use Careminate\RateLimiting\Exception\RateLimitStorageException;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimitResult;

/** @phpstan-type Counters array<string, array{count: int, expires: int}> */
final class CounterTable
{
    /** @param Counters $rows */
    public static function consume(array &$rows, string $key, RateLimit $limit, int $now, int $capacity): RateLimitResult
    {
        foreach ($rows as $id => $row) {
            if ($row['expires'] <= $now) {
                unset($rows[$id]);
            }
        }

        if (!isset($rows[$key])) {
            if (count($rows) >= $capacity) {
                throw new RateLimitStorageException('Rate limit storage capacity exhausted.');
            }
            $rows[$key] = ['count' => 0, 'expires' => $now + $limit->seconds];
        }

        $row = $rows[$key];
        if ($row['count'] >= $limit->attempts) {
            return new RateLimitResult(false, 0, max(1, $row['expires'] - $now));
        }
        ++$rows[$key]['count'];

        return new RateLimitResult(true, $limit->attempts - $rows[$key]['count'], 0);
    }

    /** @return Counters */
    public static function decode(string $json): array
    {
        $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RateLimitStorageException('Invalid counter data.');
        }
        $rows = [];
        foreach ($data as $key => $row) {
            if (!is_string($key) || preg_match('/\A[0-9a-f]{64}\z/', $key) !== 1 || !is_array($row)
                || !is_int($row['count'] ?? null) || !is_int($row['expires'] ?? null)
                || $row['count'] < 0 || $row['expires'] < 0) {
                throw new RateLimitStorageException('Invalid counter record.');
            }
            $rows[$key] = ['count' => $row['count'], 'expires' => $row['expires']];
        }
        return $rows;
    }
}
