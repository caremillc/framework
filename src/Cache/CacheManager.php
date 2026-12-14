<?php

declare(strict_types=1);

namespace Careminate\Cache;

use Careminate\Cache\Contract\CacheInterface;
use Careminate\Cache\Exception\CacheException;
use Careminate\Cache\Store\ArrayStore;
use Careminate\Cache\Store\FileStore;
use Careminate\Cache\Store\NullStore;
use Careminate\Config\Contract\RepositoryInterface;

final class CacheManager
{
    /** @var array<string, CacheInterface> */
    private array $stores = [];

    public function __construct(private readonly RepositoryInterface $config, private readonly string $basePath)
    {
    }

    public function store(?string $name = null): CacheInterface
    {
        $name ??= $this->defaultName();
        if (preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $name) !== 1
            || preg_match('/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])\z/', $name) === 1) {
            throw new CacheException('Invalid cache store name.');
        }
        if (isset($this->stores['store:' . $name])) {
            return $this->stores['store:' . $name];
        }
        $driver = $this->config->get('cache.stores.' . $name . '.driver', $name);
        $store = match ($driver) {
            'array' => new ArrayStore(),
            'null' => new NullStore(),
            'file' => new FileStore($this->basePath . '/storage/cache/' . $name),
            default => throw new CacheException('Unknown cache store.'),
        };
        return $this->stores['store:' . $name] = new Cache($store);
    }

    private function defaultName(): string
    {
        $name = $this->config->get('cache.default', 'file');
        if (!is_string($name)) {
            throw new CacheException('Invalid default cache store.');
        }
        return $name;
    }
}
