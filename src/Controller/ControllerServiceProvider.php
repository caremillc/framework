<?php

declare(strict_types=1);

namespace Careminate\Controller;

use Careminate\Container\Container;
use Careminate\Controller\Contract\ArgumentResolverInterface;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Http\ResponseFactory;
use LogicException;
use Psr\Container\ContainerInterface;

final class ControllerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            ArgumentResolver::class,
            static function (
                ContainerInterface $container
            ): ArgumentResolver {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid argument resolver container.'
                    );
                }

                return new ArgumentResolver(
                    $container
                );
            }
        );

        $container->alias(
            ArgumentResolverInterface::class,
            ArgumentResolver::class
        );


        $container->singleton(
            ControllerDispatcher::class,
            static function (
                ContainerInterface $container
            ): ControllerDispatcher {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid controller dispatcher container.'
                    );
                }

                return new ControllerDispatcher(
                    $container,
                    $container->make(
                        ArgumentResolverInterface::class
                    ),
                    $container->make(
                        ResponseFactory::class
                    )
                );
            }
        );

        $container->alias(
            DispatcherInterface::class,
            ControllerDispatcher::class
        );

        $container->alias(
            'controller.dispatcher',
            ControllerDispatcher::class
        );
    }
}
