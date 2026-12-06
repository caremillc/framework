<?php

declare(strict_types=1);

namespace Careminate\Database;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Container\Container;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Foundation\ServiceProvider;
use LogicException;
use Psr\Container\ContainerInterface;

final class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            ConnectionManager::class,
            static function (
                ContainerInterface $container
            ): ConnectionManager {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid database manager container.'
                    );
                }

                return new ConnectionManager(
                    $container->make(
                        RepositoryInterface::class
                    )
                );
            }
        );

        $container->alias(
            ConnectionManagerInterface::class,
            ConnectionManager::class
        );

        $container->alias(
            'db.manager',
            ConnectionManager::class
        );

        $container->singleton(
            ConnectionInterface::class,
            static function (
                ContainerInterface $container
            ): ConnectionInterface {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid database connection container.'
                    );
                }

                return $container->make(
                    ConnectionManagerInterface::class
                )->connection();
            }
        );

        $container->alias(
            'db',
            ConnectionInterface::class
        );
    }
}
