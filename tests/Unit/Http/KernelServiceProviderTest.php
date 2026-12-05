<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Controller\ControllerServiceProvider;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Handler\RoutingRequestHandler;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\Kernel;
use Careminate\Http\KernelServiceProvider;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Http\ResponseFactory;
use Careminate\Log\LogServiceProvider;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RoutingServiceProvider;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class KernelServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            HttpServiceProvider::class
        );

        $application->register(
            RoutingServiceProvider::class
        );

        $application->register(
            MiddlewareServiceProvider::class
        );

        $application->register(
            LogServiceProvider::class
        );

        $application->register(
            ExceptionServiceProvider::class
        );

        $application->register(
            ControllerServiceProvider::class
        );

        $application->register(
            KernelServiceProvider::class
        );

        return $application;
    }



    public function testRegistersKernelServiceProvider(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->hasProvider(
                KernelServiceProvider::class
            )
        );
    }

    public function testRegistersConcreteKernel(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            Kernel::class,
            $container->get(Kernel::class)
        );
    }

    public function testRegistersKernelContract(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            KernelInterface::class,
            $container->get(KernelInterface::class)
        );
    }

    public function testRegistersRoutingRequestHandler(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            RoutingRequestHandler::class,
            $container->get(
                RoutingRequestHandler::class
            )
        );
    }

    public function testKernelAliasesResolveSameInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $kernel = $container->get(Kernel::class);

        self::assertSame(
            $kernel,
            $container->get(KernelInterface::class)
        );

        self::assertSame(
            $kernel,
            $container->get(RequestHandlerInterface::class)
        );

        self::assertSame(
            $kernel,
            $container->get('kernel')
        );
    }

    public function testKernelIsSingleton(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->make(Kernel::class),
            $container->make(Kernel::class)
        );
    }

    public function testKernelsAreApplicationScoped(): void
    {
        $first = $this->createApplication()
            ->container()
            ->make(KernelInterface::class);

        $second = $this->createApplication()
            ->container()
            ->make(KernelInterface::class);

        self::assertNotSame($first, $second);
    }

    public function testResolvedKernelProcessesRegisteredRoutes(): void
    {
        $application = $this->createApplication();

        $container = $application->container();

        $router = $container->make(
            RouterInterface::class
        );

        $responses = $container->make(
            ResponseFactory::class
        );

        $router->get(
            '/health',
            static fn (): ResponseInterface =>
            $responses->json(['status' => 'ok'])
        );

        $kernel = $container->make(
            KernelInterface::class
        );

        $request = new Psr17Factory()
            ->createServerRequest('GET', '/health');

        $response = $kernel->handle($request);

        self::assertTrue(
            $application->isBooted()
        );

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            '{"status":"ok"}',
            (string) $response->getBody()
        );
    }
}
