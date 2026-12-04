<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Routing\Exception\DuplicateRouteException;
use Careminate\Routing\Route;
use Careminate\Routing\RouteCollection;
use PHPUnit\Framework\TestCase;

final class RouteCollectionTest extends TestCase
{
    public function testCollectionIsInitiallyEmpty(): void
    {
        $collection = new RouteCollection();

        self::assertSame([], $collection->all());
        self::assertSame(0, $collection->count());
    }

    public function testAddsRoute(): void
    {
        $collection = new RouteCollection();

        $route = new Route(
            ['GET'],
            '/',
            'HomeController'
        );

        $collection->add($route);

        self::assertSame([$route], $collection->all());
        self::assertSame(1, $collection->count());
    }

    public function testPreservesRegistrationOrder(): void
    {
        $collection = new RouteCollection();

        $first = new Route(
            ['GET'],
            '/first',
            'FirstController'
        );

        $second = new Route(
            ['GET'],
            '/second',
            'SecondController'
        );

        $collection->add($first);
        $collection->add($second);

        self::assertSame(
            [$first, $second],
            $collection->all()
        );
    }

    public function testRetrievesNamedRoute(): void
    {
        $collection = new RouteCollection();

        $route = new Route(
            ['GET'],
            '/',
            'HomeController',
            'home'
        );

        $collection->add($route);

        self::assertTrue(
            $collection->hasNamed('home')
        );

        self::assertSame(
            $route,
            $collection->named('home')
        );
    }

    public function testMissingNamedRouteReturnsNull(): void
    {
        $collection = new RouteCollection();

        self::assertFalse(
            $collection->hasNamed('missing')
        );

        self::assertNull(
            $collection->named('missing')
        );
    }

    public function testRejectsDuplicateRoute(): void
    {
        $collection = new RouteCollection();

        $collection->add(
            new Route(
                ['GET'],
                '/',
                'FirstController'
            )
        );

        $this->expectException(
            DuplicateRouteException::class
        );

        $collection->add(
            new Route(
                ['GET'],
                '/',
                'SecondController'
            )
        );
    }

    public function testRejectsDuplicateRouteName(): void
    {
        $collection = new RouteCollection();

        $collection->add(
            new Route(
                ['GET'],
                '/first',
                'FirstController',
                'example'
            )
        );

        $this->expectException(
            DuplicateRouteException::class
        );

        $collection->add(
            new Route(
                ['GET'],
                '/second',
                'SecondController',
                'example'
            )
        );
    }

    public function testAllowsSamePathWithDifferentMethods(): void
    {
        $collection = new RouteCollection();

        $collection->add(
            new Route(
                ['GET'],
                '/users',
                'ListUsersController'
            )
        );

        $collection->add(
            new Route(
                ['POST'],
                '/users',
                'CreateUserController'
            )
        );

        self::assertSame(2, $collection->count());
    }

    public function testRejectsOverlappingMethodDefinitions(): void
    {
        $collection = new RouteCollection();

        $collection->add(
            new Route(
                ['GET', 'POST'],
                '/users',
                'FirstController'
            )
        );

        $this->expectException(
            DuplicateRouteException::class
        );

        $collection->add(
            new Route(
                ['POST', 'PUT'],
                '/users',
                'SecondController'
            )
        );
    }
}
