<?php

declare(strict_types=1);

namespace Careminate\Filesystem;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Container\Container;
use Careminate\Filesystem\Contract\FilesystemInterface;
use Careminate\Filesystem\Contract\FilesystemManagerInterface;
use Careminate\Foundation\ServiceProvider;
use LogicException;
use Psr\Container\ContainerInterface;

final class FilesystemServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            PathNormalizer::class,
            static fn (
                ContainerInterface $container
            ): PathNormalizer => new PathNormalizer()
        );

        $container->singleton(
            FilesystemManager::class,
            static function (
                ContainerInterface $container
            ): FilesystemManager {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid filesystem manager container.'
                    );
                }

                return new FilesystemManager(
                    $container->make(
                        RepositoryInterface::class
                    ),
                    $container->make(
                        PathNormalizer::class
                    )
                );
            }
        );

        $container->alias(
            FilesystemManagerInterface::class,
            FilesystemManager::class
        );

        $container->alias(
            'filesystem.manager',
            FilesystemManager::class
        );

        $container->singleton(
            FilesystemInterface::class,
            static function (
                ContainerInterface $container
            ): FilesystemInterface {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid filesystem container.'
                    );
                }

                return $container->make(
                    FilesystemManagerInterface::class
                )->disk();
            }
        );

        $container->alias(
            'filesystem',
            FilesystemInterface::class
        );
    }
}
