<?php

declare(strict_types=1);

namespace Careminate\Exception;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Container\Container;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Http\ResponseFactory;
use LogicException;
use Psr\Container\ContainerInterface;

final class ExceptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            ExceptionReporter::class,
            static fn (
                ContainerInterface $container
            ): ExceptionReporter =>
            new ExceptionReporter()
        );

        $container->alias(
            ExceptionReporterInterface::class,
            ExceptionReporter::class
        );

        $container->singleton(
            ExceptionHandler::class,
            static function (
                ContainerInterface $container
            ): ExceptionHandler {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid exception handler container.'
                    );
                }

                return new ExceptionHandler(
                    $container->make(ResponseFactory::class),
                    $container->make(
                        ExceptionReporterInterface::class
                    ),
                    $container->make(RepositoryInterface::class)
                );
            }
        );

        $container->alias(
            ExceptionHandlerInterface::class,
            ExceptionHandler::class
        );

        $container->alias(
            'exceptions',
            ExceptionHandler::class
        );

        $container->singleton(
            ExceptionHandlingMiddleware::class,
            static function (
                ContainerInterface $container
            ): ExceptionHandlingMiddleware {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid exception middleware container.'
                    );
                }

                return new ExceptionHandlingMiddleware(
                    $container->make(
                        ExceptionHandlerInterface::class
                    )
                );
            }
        );
    }
}
