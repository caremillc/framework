<?php

declare(strict_types=1);

namespace Careminate\Log;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Container\Container;
use Careminate\Foundation\ServiceProvider;
use Careminate\Log\Contract\LoggerManagerInterface;
use LogicException;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

final class LogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            LoggerManager::class,
            static function (
                ContainerInterface $container
            ): LoggerManager {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid logger manager container.'
                    );
                }

                return new LoggerManager(
                    $container->make(
                        RepositoryInterface::class
                    )
                );
            }
        );

        $container->alias(
            LoggerManagerInterface::class,
            LoggerManager::class
        );

        $container->alias(
            'log.manager',
            LoggerManager::class
        );

        $container->singleton(
            LoggerInterface::class,
            static function (
                ContainerInterface $container
            ): LoggerInterface {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid logger container.'
                    );
                }

                return $container->make(
                    LoggerManagerInterface::class
                )->channel();
            }
        );

        $container->alias(
            'log',
            LoggerInterface::class
        );
    }
}
