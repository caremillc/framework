<?php

declare(strict_types=1);

namespace Careminate\Cache\Store;

use Careminate\Cache\CacheItem;
use Careminate\Cache\Contract\CacheStoreInterface;

final class NullStore implements CacheStoreInterface
{
    public function read(string $key, int $now): ?CacheItem
    {
        return null;
    }

    public function write(string $key, CacheItem $item, int $now): bool
    {
        return false;
    }

    public function delete(string $key): bool
    {
        return true;
    }

    public function clear(): bool
    {
        return true;
    }
}
