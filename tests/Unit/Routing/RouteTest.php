<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Routing\Route;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    public function testStoresRouteDefinition(): void
    {
        $handler = static fn (): string => 'Home';

        $route = new Route(
            ['GET'],
            '/',
            $handler,
            'home'
        );

        self::assertSame(['GET'], $route->methods());
        self::assertSame('/', $route->path());
        self::assertSame($handler, $route->handler());
        self::assertSame('home', $route->name());
    }

    public function testNormalizesHttpMethods(): void
    {
        $route = new Route(
            ['get', 'post', 'GET'],
            '/',
            'HomeController'
        );

        self::assertSame(
            ['GET', 'POST'],
            $route->methods()
        );
    }

    public function testSupportsMethod(): void
    {
        $route = new Route(
            ['GET'],
            '/',
            'HomeController'
        );

        self::assertTrue($route->supportsMethod('GET'));
        self::assertFalse($route->supportsMethod('POST'));
    }

    public function testRecognizesStaticRoute(): void
    {
        $route = new Route(
            ['GET'],
            '/users',
            'UserController'
        );

        self::assertTrue($route->isStatic());
        self::assertSame([], $route->matchPath('/users'));
        self::assertNull($route->matchPath('/posts'));
    }

    public function testMatchesDynamicRoute(): void
    {
        $route = new Route(
            ['GET'],
            '/users/{id}',
            'UserController'
        );

        self::assertFalse($route->isStatic());

        self::assertSame(
            ['id' => '42'],
            $route->matchPath('/users/42')
        );
    }

    public function testMatchesMultipleParameters(): void
    {
        $route = new Route(
            ['GET'],
            '/users/{id}/posts/{post}',
            'PostController'
        );

        self::assertSame(
            [
                'id' => '42',
                'post' => '10',
            ],
            $route->matchPath('/users/42/posts/10')
        );
    }

    public function testAppliesParameterConstraints(): void
    {
        $route = new Route(
            ['GET'],
            '/users/{id}',
            'UserController',
            null,
            ['id' => '[0-9]+']
        );

        self::assertSame(
            ['id' => '42'],
            $route->matchPath('/users/42')
        );

        self::assertNull(
            $route->matchPath('/users/abc')
        );
    }

    public function testDecodesRouteParameters(): void
    {
        $route = new Route(
            ['GET'],
            '/hello/{name}',
            'HelloController'
        );

        self::assertSame(
            ['name' => 'John Doe'],
            $route->matchPath('/hello/John%20Doe')
        );
    }

    public function testRejectsEncodedPathSeparator(): void
    {
        $route = new Route(
            ['GET'],
            '/files/{name}',
            'FileController'
        );

        self::assertNull(
            $route->matchPath('/files/a%2Fb')
        );

        self::assertNull(
            $route->matchPath('/files/a%5Cb')
        );
    }

    public function testRejectsMissingParameter(): void
    {
        $route = new Route(
            ['GET'],
            '/users/{id}',
            'UserController'
        );

        self::assertNull(
            $route->matchPath('/users/')
        );
    }

    public function testRejectsInvalidRoutePath(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            'users',
            'UserController'
        );
    }

    public function testRejectsDuplicateParameters(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            '/users/{id}/{id}',
            'UserController'
        );
    }

    public function testRejectsInvalidParameterSyntax(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            '/users/{invalid-name}',
            'UserController'
        );
    }

    public function testRejectsInvalidConstraint(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            '/users/{id}',
            'UserController',
            null,
            ['id' => '[']
        );
    }

    public function testRejectsUnknownConstraintParameter(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            '/users/{id}',
            'UserController',
            null,
            ['name' => '[a-z]+']
        );
    }

    public function testStoresControllerActionHandler(): void
    {
        $handler = [
            'UserController',
            'show',
        ];

        $route = new Route(
            ['GET'],
            '/users/{id}',
            $handler
        );

        self::assertSame(
            $handler,
            $route->handler()
        );

        self::assertSame(
            ['id' => '42'],
            $route->matchPath('/users/42')
        );
    }

    public function testRejectsEmptyControllerAction(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Route(
            ['GET'],
            '/',
            ['UserController', '']
        );
    }
}
