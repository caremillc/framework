<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Container\Container;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\ORM\Event\Contract\ModelEventDispatcherInterface;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
use Careminate\Database\ORM\Relationship\RelationLoader;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\ORM\Scope\ScopeRegistry;
use Careminate\Database\ORM\SoftDelete\SoftDeleteManager;
use Careminate\Foundation\ServiceProvider;
use LogicException;
use Psr\Container\ContainerInterface;

final class ORMServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            ModelObserverRegistry::class,
            static fn (
                ContainerInterface $container
            ): ModelObserverRegistry =>
            new ModelObserverRegistry(
                self::concrete($container)
            )
        );

        $container->singleton(
            ModelEventDispatcher::class,
            static fn (
                ContainerInterface $container
            ): ModelEventDispatcher =>
            new ModelEventDispatcher(
                self::concrete($container)->make(
                    ModelObserverRegistry::class
                )
            )
        );

        $container->alias(
            ModelEventDispatcherInterface::class,
            ModelEventDispatcher::class
        );

        $container->singleton(
            ModelHydrator::class,
            static fn (
                ContainerInterface $container
            ): ModelHydrator =>
            new ModelHydrator(
                self::concrete($container)->make(
                    ModelEventDispatcher::class
                )
            )
        );

        $container->singleton(
            RelationLoader::class,
            static fn (
                ContainerInterface $container
            ): RelationLoader =>
            new RelationLoader(
                self::concrete($container)->make(
                    ModelHydrator::class
                )
            )
        );

        $container->singleton(
            RelationManager::class,
            static fn (
                ContainerInterface $container
            ): RelationManager =>
            new RelationManager(
                self::concrete($container)->make(
                    RelationLoader::class
                )
            )
        );

        $container->singleton(
            ScopeRegistry::class,
            static fn (
                ContainerInterface $container
            ): ScopeRegistry => new ScopeRegistry()
        );

        $container->singleton(
            SoftDeleteManager::class,
            static fn (
                ContainerInterface $container
            ): SoftDeleteManager => new SoftDeleteManager()
        );
        $container->singleton(
            ModelManager::class,
            static function (
                ContainerInterface $container
            ): ModelManager {
                $container = self::concrete(
                    $container
                );

                return new ModelManager(
                    $container->make(ConnectionManagerInterface::class),
                    $container->make(ModelHydrator::class),
                    $container->make(RelationManager::class),
                    $container->make(ScopeRegistry::class),
                    $container->make(SoftDeleteManager::class)
                );
            }
        );

        $container->alias(
            'orm.scopes',
            ScopeRegistry::class
        );

        $container->alias(
            'orm.soft-deletes',
            SoftDeleteManager::class
        );

        $container->alias(
            'orm',
            ModelManager::class
        );

        $container->alias(
            'orm.relations',
            RelationManager::class
        );

        $container->alias(
            'orm.events',
            ModelEventDispatcher::class
        );

        $container->alias(
            'orm.observers',
            ModelObserverRegistry::class
        );
    }

    private static function concrete(
        ContainerInterface $container
    ): Container {
        if (!$container instanceof Container) {
            throw new LogicException(
                'Invalid ORM service container.'
            );
        }

        return $container;
    }
}
