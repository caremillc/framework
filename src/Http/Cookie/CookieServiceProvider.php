<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

use Careminate\Foundation\ServiceProvider;
use Careminate\Http\Cookie\Contract\CookieJarInterface;
use Psr\Container\ContainerInterface;

final class CookieServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(CookieFactory::class, static fn (ContainerInterface $c): CookieFactory => new CookieFactory());
        $container->singleton(CookieJar::class, static fn (ContainerInterface $c): CookieJar => new CookieJar());
        $container->alias(CookieJarInterface::class, CookieJar::class);
        $container->alias('cookies', CookieJar::class);

    }
}
