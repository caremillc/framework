<?php

declare(strict_types=1);

namespace Careminate\Cache\Contract;

use Careminate\Cache\CacheItem;

interface CacheStoreInterface
{
    public function read(string $key, int $now): ?CacheItem;

    public function write(string $key, CacheItem $item, int $now): bool;

    public function delete(string $key): bool;

    public function clear(): bool;
}
