<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Container\Container;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Foundation\Application;
use Careminate\Foundation\ServiceProvider;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Handler\RoutingRequestHandler;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Routing\Contract\RouterInterface;
use LogicException;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class KernelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            RoutingRequestHandler::class,
            static function (
                ContainerInterface $container
            ): RoutingRequestHandler {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid routing handler container.'
                    );
                }

                return new RoutingRequestHandler(
                    $container->make(RouterInterface::class),
                    $container->make(
                        ExceptionHandlerInterface::class
                    ),
                    $container->make(
                        DispatcherInterface::class
                    ),
                    $container
                );
            }
        );

        $container->singleton(
            Kernel::class,
            static function (
                ContainerInterface $container
            ): Kernel {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid HTTP kernel container.'
                    );
                }

                return new Kernel(
                    $container->make(Application::class),
                    $container->make(RequestFactoryInterface::class),
                    $container->make(ResponseFactory::class),
                    $container->make(ResponseEmitterInterface::class),
                    $container->make(PipelineInterface::class),
                    $container->make(RoutingRequestHandler::class),
                    $container->make(ExceptionHandlerInterface::class)
                );
            }
        );

        $container->alias(KernelInterface::class, Kernel::class);

        $container->alias(RequestHandlerInterface::class, Kernel::class);

        $container->alias('kernel', Kernel::class);
    }
}
