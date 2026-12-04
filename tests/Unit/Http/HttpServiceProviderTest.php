<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Foundation\Application;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\RequestFactory;
use Careminate\Http\ResponseEmitter;
use Careminate\Http\ResponseFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestFactoryInterface as PsrRequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface as PsrResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class HttpServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            HttpServiceProvider::class
        );

        return $application;
    }

    public function testRegistersHttpServiceProvider(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->hasProvider(
                HttpServiceProvider::class
            )
        );
    }

    public function testRegistersPsr17Factory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            Psr17Factory::class,
            $container->get(Psr17Factory::class)
        );
    }

    public function testRegistersPsrRequestFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            PsrRequestFactoryInterface::class,
            $container->get(
                PsrRequestFactoryInterface::class
            )
        );
    }

    public function testRegistersPsrResponseFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            PsrResponseFactoryInterface::class,
            $container->get(
                PsrResponseFactoryInterface::class
            )
        );
    }

    public function testRegistersServerRequestFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ServerRequestFactoryInterface::class,
            $container->get(
                ServerRequestFactoryInterface::class
            )
        );
    }

    public function testRegistersStreamFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            StreamFactoryInterface::class,
            $container->get(
                StreamFactoryInterface::class
            )
        );
    }

    public function testRegistersUploadedFileFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            UploadedFileFactoryInterface::class,
            $container->get(
                UploadedFileFactoryInterface::class
            )
        );
    }

    public function testRegistersUriFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            UriFactoryInterface::class,
            $container->get(
                UriFactoryInterface::class
            )
        );
    }

    public function testPsrFactoriesShareSameInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $factory = $container->get(
            Psr17Factory::class
        );

        self::assertSame(
            $factory,
            $container->get(
                PsrRequestFactoryInterface::class
            )
        );

        self::assertSame(
            $factory,
            $container->get(
                PsrResponseFactoryInterface::class
            )
        );

        self::assertSame(
            $factory,
            $container->get(
                StreamFactoryInterface::class
            )
        );
    }

    public function testRegistersServerRequestCreator(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ServerRequestCreator::class,
            $container->get(
                ServerRequestCreator::class
            )
        );
    }

    public function testRegistersCareminateRequestFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            RequestFactory::class,
            $container->get(
                RequestFactoryInterface::class
            )
        );
    }

    public function testRegistersCareminateResponseFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ResponseFactory::class,
            $container->get(ResponseFactory::class)
        );
    }

    public function testRegistersResponseEmitter(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ResponseEmitter::class,
            $container->get(
                ResponseEmitterInterface::class
            )
        );
    }

    public function testRequestFactoryIsSingleton(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(RequestFactory::class),
            $container->get(RequestFactoryInterface::class)
        );
    }

    public function testResponseFactoryIsSingleton(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(ResponseFactory::class),
            $container->get(ResponseFactory::class)
        );
    }

    public function testHttpServicesAreApplicationScoped(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        self::assertNotSame(
            $first->container()->get(Psr17Factory::class),
            $second->container()->get(Psr17Factory::class)
        );
    }

    public function testApplicationBootsWithHttpProvider(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertInstanceOf(
            ResponseFactory::class,
            $application->container()->get(
                ResponseFactory::class
            )
        );
    }
}
