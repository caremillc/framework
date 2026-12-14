<?php

declare(strict_types=1);

namespace Careminate\RateLimiting;

use Careminate\Foundation\ServiceProvider;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\Contract\RateLimitStoreInterface;
use Careminate\RateLimiting\Store\FileStore;
use Psr\Container\ContainerInterface;

final class RateLimitingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $directory = $this->application()->basePath() . '/storage/rate-limits';
        $container->singleton(RateLimitStoreInterface::class, static fn (ContainerInterface $c): RateLimitStoreInterface => new FileStore($directory));
        $container->singleton(RateLimiter::class, static function (ContainerInterface $c): RateLimiter {
            $store = $c->get(RateLimitStoreInterface::class);
            if (!$store instanceof RateLimitStoreInterface) {
                throw new \LogicException('Invalid rate limit store binding.');
            }
            return new RateLimiter($store);
        });
        $container->alias(RateLimiterInterface::class, RateLimiter::class);
        $container->alias('rate.limiter', RateLimiter::class);
    }
}
