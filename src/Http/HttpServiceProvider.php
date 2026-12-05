<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Container\Container;
use Careminate\Foundation\ServiceProvider;
use Careminate\Http\Contract\HttpOutputInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Output\NativeHttpOutput;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestFactoryInterface as PsrRequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface as PsrResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class HttpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            Psr17Factory::class,
            static fn (
                ContainerInterface $container
            ): Psr17Factory => new Psr17Factory()
        );

        $container->alias(
            PsrRequestFactoryInterface::class,
            Psr17Factory::class
        );

        $container->alias(
            PsrResponseFactoryInterface::class,
            Psr17Factory::class
        );

        $container->alias(
            ServerRequestFactoryInterface::class,
            Psr17Factory::class
        );

        $container->alias(
            StreamFactoryInterface::class,
            Psr17Factory::class
        );

        $container->alias(
            UploadedFileFactoryInterface::class,
            Psr17Factory::class
        );

        $container->alias(
            UriFactoryInterface::class,
            Psr17Factory::class
        );

        $container->singleton(
            ServerRequestCreator::class,
            static function (
                ContainerInterface $container
            ): ServerRequestCreator {
                $factory = $container->get(
                    Psr17Factory::class
                );

                if (!$factory instanceof Psr17Factory) {
                    throw new \LogicException(
                        'Invalid PSR-17 factory binding.'
                    );
                }

                return new ServerRequestCreator(
                    $factory,
                    $factory,
                    $factory,
                    $factory
                );
            }
        );

        $container->singleton(
            RequestFactory::class,
            static function (
                ContainerInterface $container
            ): RequestFactory {
                $factory = $container->get(
                    ServerRequestFactoryInterface::class
                );

                $creator = $container->get(
                    ServerRequestCreator::class
                );

                if (
                    !$factory instanceof ServerRequestFactoryInterface
                    || !$creator instanceof ServerRequestCreator
                ) {
                    throw new \LogicException(
                        'Invalid HTTP request factory dependencies.'
                    );
                }

                return new RequestFactory(
                    $factory,
                    $creator
                );
            }
        );
        $container->singleton(
            NativeHttpOutput::class,
            static fn (
                ContainerInterface $container
            ): NativeHttpOutput =>
            new NativeHttpOutput()
        );

        $container->alias(
            HttpOutputInterface::class,
            NativeHttpOutput::class
        );
        $container->alias(
            RequestFactoryInterface::class,
            RequestFactory::class
        );

        $container->singleton(
            ResponseFactory::class,
            static function (
                ContainerInterface $container
            ): ResponseFactory {
                $responses = $container->get(
                    PsrResponseFactoryInterface::class
                );

                $streams = $container->get(
                    StreamFactoryInterface::class
                );

                if (
                    !$responses instanceof PsrResponseFactoryInterface
                    || !$streams instanceof StreamFactoryInterface
                ) {
                    throw new \LogicException(
                        'Invalid HTTP response factory dependencies.'
                    );
                }

                return new ResponseFactory(
                    $responses,
                    $streams
                );
            }
        );

        $container->singleton(
            ResponseEmitter::class,
            static function (
                ContainerInterface $container
            ): ResponseEmitter {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid response emitter container.'
                    );
                }

                return new ResponseEmitter(
                    $container->make(
                        HttpOutputInterface::class
                    )
                );
            }
        );

        $container->alias(
            ResponseEmitterInterface::class,
            ResponseEmitter::class
        );

        $container->singleton(
            BinaryFileResponseFactory::class,
            static function (
                ContainerInterface $container
            ): BinaryFileResponseFactory {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid binary response factory container.'
                    );
                }

                return new BinaryFileResponseFactory(
                    $container->make(
                        ResponseFactoryInterface::class
                    ),
                    $container->make(
                        StreamFactoryInterface::class
                    )
                );
            }
        );
    }
}
