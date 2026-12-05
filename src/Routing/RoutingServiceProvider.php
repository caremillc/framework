<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Container\Container;
use Careminate\Foundation\ServiceProvider;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Contract\UrlGeneratorInterface;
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

        $container->singleton(
            UrlGenerator::class,
            static function (
                ContainerInterface $container
            ): UrlGenerator {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid URL generator container.'
                    );
                }

                return new UrlGenerator(
                    $container->make(
                        RouterInterface::class
                    )
                );
            }
        );

        $container->alias(
            UrlGeneratorInterface::class,
            UrlGenerator::class
        );

        $container->alias(
            'url',
            UrlGenerator::class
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
