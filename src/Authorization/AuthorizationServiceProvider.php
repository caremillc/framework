<?php

declare(strict_types=1);

namespace Careminate\Authorization;

use Careminate\Authorization\Contract\GateInterface;
use Careminate\Authorization\Contract\PermissionResolverInterface;
use Careminate\Container\Container;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;

final class AuthorizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(PolicyRegistry::class, static fn (ContainerInterface $container): PolicyRegistry => new PolicyRegistry());
        $container->singleton(Gate::class, static function (ContainerInterface $container): Gate {
            if (!$container instanceof Container) {
                throw new \LogicException('Invalid authorization container.');
            }
            return new Gate($container->make(PolicyRegistry::class), $container->has(PermissionResolverInterface::class) ? $container->make(PermissionResolverInterface::class) : null);
        });
        $container->alias(GateInterface::class, Gate::class);
        $container->alias('gate', Gate::class);
    }
}
