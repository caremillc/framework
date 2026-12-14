<?php

declare(strict_types=1);

namespace Careminate\Cache;

use Careminate\Cache\Contract\CacheInterface;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;

final class CacheServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $config = $this->application()->config();
        $basePath = $this->application()->basePath();
        $container->singleton(CacheManager::class, static fn (ContainerInterface $c): CacheManager => new CacheManager($config, $basePath));
        $container->singleton(CacheInterface::class, static function (ContainerInterface $c): CacheInterface {
            $manager = $c->get(CacheManager::class);
            if (!$manager instanceof CacheManager) {
                throw new \LogicException('Invalid cache manager binding.');
            }
            return $manager->store();
        });
        $container->alias(\Psr\SimpleCache\CacheInterface::class, CacheInterface::class);
        $container->alias('cache', CacheInterface::class);
        $container->alias('cache.manager', CacheManager::class);
    }
}
