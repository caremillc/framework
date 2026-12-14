<?php

declare(strict_types=1);

namespace Careminate\Security\Csrf;

use Careminate\Foundation\ServiceProvider;
use Careminate\Security\Csrf\Contract\CsrfTokenManagerInterface;
use Psr\Container\ContainerInterface;

final class CsrfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(CsrfTokenManager::class, static fn (ContainerInterface $c): CsrfTokenManager => new CsrfTokenManager());
        $container->alias(CsrfTokenManagerInterface::class, CsrfTokenManager::class);
        $container->alias('csrf', CsrfTokenManager::class);
    }
}
