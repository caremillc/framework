<?php

declare(strict_types=1);

namespace Careminate\Cache\Store;

use Careminate\Cache\CacheItem;
use Careminate\Cache\Contract\CacheStoreInterface;

final class ArrayStore implements CacheStoreInterface
{
    /** @var array<string, CacheItem> */
    private array $items = [];

    public function read(string $key, int $now): ?CacheItem
    {
        $item = $this->items['k:' . $key] ?? null;
        if ($item !== null && $item->expired($now)) {
            $this->delete($key);
            return null;
        }
        return $item;
    }

    public function write(string $key, CacheItem $item, int $now): bool
    {
        foreach ($this->items as $name => $existing) {
            if ($existing->expired($now)) {
                unset($this->items[$name]);
            }
        }
        $this->items['k:' . $key] = $item;
        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->items['k:' . $key]);
        return true;
    }

    public function clear(): bool
    {
        $this->items = [];
        return true;
    }
}
