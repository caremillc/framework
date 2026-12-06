<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Container\Container;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Migration\Exception\MigrationException;
use Careminate\Foundation\Application;
use Careminate\Foundation\ServiceProvider;
use LogicException;
use Psr\Container\ContainerInterface;

final class MigrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            MigrationLoader::class,
            static function (
                ContainerInterface $container
            ): MigrationLoader {
                $container = self::concrete($container);

                $application = $container->make(
                    Application::class
                );

                $config = $container->make(
                    RepositoryInterface::class
                );

                $directory = $config->get(
                    'database.migrations.path',
                    $application->basePath()
                    . '/database/migrations'
                );

                if (!is_string($directory)) {
                    throw new MigrationException(
                        'Invalid migration directory configuration.'
                    );
                }

                return new MigrationLoader(
                    $directory
                );
            }
        );

        $container->singleton(
            MigrationLock::class,
            static function (
                ContainerInterface $container
            ): MigrationLock {
                $container = self::concrete($container);

                $application = $container->make(
                    Application::class
                );

                $config = $container->make(
                    RepositoryInterface::class
                );

                $directory = $config->get(
                    'database.migrations.lock_path',
                    $application->basePath()
                    . '/storage/database'
                );

                if (!is_string($directory)) {
                    throw new MigrationException(
                        'Invalid migration lock configuration.'
                    );
                }

                return new MigrationLock(
                    $directory
                );
            }
        );

        $container->singleton(
            MigrationGenerator::class,
            static function (
                ContainerInterface $container
            ): MigrationGenerator {
                return new MigrationGenerator(
                    self::concrete($container)->make(
                        MigrationLoader::class
                    )
                );
            }
        );

        $container->singleton(
            Migrator::class,
            static function (
                ContainerInterface $container
            ): Migrator {
                $container = self::concrete($container);

                return new Migrator(
                    $container->make(
                        ConnectionManagerInterface::class
                    ),
                    $container->make(
                        MigrationLoader::class
                    ),
                    $container->make(
                        MigrationLock::class
                    )
                );
            }
        );

        $container->alias(
            'db.migrator',
            Migrator::class
        );
    }

    private static function concrete(
        ContainerInterface $container
    ): Container {
        if (!$container instanceof Container) {
            throw new LogicException(
                'Invalid migration service container.'
            );
        }

        return $container;
    }
}
