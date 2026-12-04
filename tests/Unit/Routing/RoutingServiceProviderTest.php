<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Foundation\Application;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RouteCollection;
use Careminate\Routing\Router;
use Careminate\Routing\RoutingServiceProvider;
use PHPUnit\Framework\TestCase;

final class RoutingServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            RoutingServiceProvider::class
        );

        return $application;
    }

    public function testRegistersRoutingServiceProvider(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->hasProvider(
                RoutingServiceProvider::class
            )
        );
    }

    public function testRegistersRouteCollection(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            RouteCollection::class,
            $container->get(RouteCollection::class)
        );
    }

    public function testRegistersRouter(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            Router::class,
            $container->get(Router::class)
        );
    }

    public function testRouterAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $router = $container->get(Router::class);

        self::assertSame(
            $router,
            $container->get(RouterInterface::class)
        );

        self::assertSame(
            $router,
            $container->get('router')
        );
    }

    public function testRouterUsesRegisteredCollection(): void
    {
        $container = $this->createApplication()
            ->container();

        $router = $container->make(RouterInterface::class);

        $collection = $container->make(
            RouteCollection::class
        );

        $route = $router->get(
            '/',
            'HomeController'
        );

        self::assertSame(
            [$route],
            $collection->all()
        );
    }

    public function testApplicationsHaveIndependentRouters(): void
    {
        $first = $this->createApplication()
            ->container()
            ->make(RouterInterface::class);

        $second = $this->createApplication()
            ->container()
            ->make(RouterInterface::class);

        $first->get('/', 'HomeController');

        self::assertNotSame($first, $second);
        self::assertCount(1, $first->routes());
        self::assertSame([], $second->routes());
    }

    public function testApplicationBootsWithRoutingProvider(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertInstanceOf(
            RouterInterface::class,
            $application->container()->get(
                RouterInterface::class
            )
        );
    }
}
