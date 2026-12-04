<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Foundation\ServiceProvider;
use Careminate\Routing\Contract\RouterInterface;
use LogicException;
use Psr\Container\ContainerInterface;

final class RoutingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            RouteCollection::class,
            static fn (
                ContainerInterface $container
            ): RouteCollection => new RouteCollection()
        );

        $container->singleton(
            Router::class,
            static function (
                ContainerInterface $container
            ): Router {
                $collection = $container->get(
                    RouteCollection::class
                );

                if (!$collection instanceof RouteCollection) {
                    throw new LogicException(
                        'Invalid route collection binding.'
                    );
                }

                return new Router($collection);
            }
        );

        $container->alias(
            RouterInterface::class,
            Router::class
        );

        $container->alias(
            'router',
            Router::class
        );
    }
}
