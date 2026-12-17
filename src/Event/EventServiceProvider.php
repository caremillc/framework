<?php

declare(strict_types=1);

namespace Careminate\Event;

use Careminate\Event\Contract\EventDispatcherInterface;
use Careminate\Event\Contract\ListenerRegistryInterface;
use Careminate\Event\Exception\EventException;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;

final class EventServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        /*
        |--------------------------------------------------------------------------
        | Listener registry
        |--------------------------------------------------------------------------
        */

        $container->singleton(
            ListenerRegistry::class,
            static fn (
                ContainerInterface $c
            ): ListenerRegistry => new ListenerRegistry()
        );

        $container->alias(
            ListenerRegistryInterface::class,
            ListenerRegistry::class
        );

        /*
        |--------------------------------------------------------------------------
        | Listener provider
        |--------------------------------------------------------------------------
        */

        $container->singleton(
            ListenerProvider::class,
            static function (
                ContainerInterface $c
            ) use ($container): ListenerProvider {
                $registry = $c->get(
                    ListenerRegistryInterface::class
                );

                if (!$registry instanceof ListenerRegistryInterface) {
                    throw new EventException(
                        'Invalid listener registry.'
                    );
                }

                $resolve = static function (
                    string $class
                ) use ($container): object {
                    if (
                        !class_exists($class)
                        && !interface_exists($class)
                    ) {
                        throw new EventException(
                            sprintf(
                                'Invalid event listener class "%s".',
                                $class
                            )
                        );
                    }

                    return $container->make($class);
                };

                return new ListenerProvider(
                    $registry,
                    $resolve
                );
            }
        );

        $container->alias(
            ListenerProviderInterface::class,
            ListenerProvider::class
        );

        /*
        |--------------------------------------------------------------------------
        | Event dispatcher
        |--------------------------------------------------------------------------
        */

        $container->singleton(
            EventDispatcher::class,
            static function (
                ContainerInterface $c
            ): EventDispatcher {
                $provider = $c->get(
                    ListenerProviderInterface::class
                );

                if (!$provider instanceof ListenerProviderInterface) {
                    throw new EventException(
                        'Invalid listener provider.'
                    );
                }

                return new EventDispatcher($provider);
            }
        );

        $container->alias(
            EventDispatcherInterface::class,
            EventDispatcher::class
        );

        $container->alias(
            PsrEventDispatcherInterface::class,
            EventDispatcher::class
        );

        $container->alias(
            'events',
            EventDispatcher::class
        );

        $container->alias(
            'events.listeners',
            ListenerRegistry::class
        );
    }
}
