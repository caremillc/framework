<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

use Careminate\Container\Container;
use Careminate\Foundation\ServiceProvider;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use LogicException;
use Psr\Container\ContainerInterface;

final class MiddlewareServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            MiddlewarePipeline::class,
            static function (
                ContainerInterface $container
            ): MiddlewarePipeline {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid middleware container.'
                    );
                }

                return new MiddlewarePipeline(
                    $container
                );
            }
        );

        $container->alias(
            PipelineInterface::class,
            MiddlewarePipeline::class
        );

        $container->alias(
            'middleware',
            MiddlewarePipeline::class
        );
    }
}
