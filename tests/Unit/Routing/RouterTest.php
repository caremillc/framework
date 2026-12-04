<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Routing\RouteCollection;
use Careminate\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class RouterTest extends TestCase
{
    private function createRouter(): Router
    {
        return new Router(new RouteCollection());
    }

    private function request(
        string $method,
        string $path
    ): ServerRequestInterface {
        return new Psr17Factory()
            ->createServerRequest($method, $path);
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(
            RouterInterface::class,
            $this->createRouter()
        );
    }

    public function testMatchesStaticRoute(): void
    {
        $router = $this->createRouter();

        $route = $router->get(
            '/',
            'HomeController'
        );

        $match = $router->match(
            $this->request('GET', '/')
        );

        self::assertSame($route, $match->route());
        self::assertSame([], $match->parameters());
    }

    public function testMatchesDynamicRoute(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users/{id}',
            'UserController'
        );

        $match = $router->match(
            $this->request('GET', '/users/42')
        );

        self::assertSame(
            ['id' => '42'],
            $match->parameters()
        );

        self::assertSame(
            '42',
            $match->parameter('id')
        );

        self::assertTrue(
            $match->hasParameter('id')
        );
    }

    public function testMatchesPostRoute(): void
    {
        $router = $this->createRouter();

        $route = $router->post(
            '/users',
            'CreateUserController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request('POST', '/users')
            )->route()
        );
    }

    public function testMatchesDeleteRoute(): void
    {
        $router = $this->createRouter();

        $route = $router->delete(
            '/users/{id}',
            'DeleteUserController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request('DELETE', '/users/42')
            )->route()
        );
    }

    public function testSupportsMultipleMethods(): void
    {
        $router = $this->createRouter();

        $route = $router->map(
            ['PUT', 'PATCH'],
            '/users/{id}',
            'UpdateUserController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request('PUT', '/users/42')
            )->route()
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request('PATCH', '/users/42')
            )->route()
        );
    }

    public function testRetrievesNamedRoute(): void
    {
        $router = $this->createRouter();

        $route = $router->get(
            '/',
            'HomeController',
            'home'
        );

        self::assertSame(
            $route,
            $router->named('home')
        );

        self::assertNull(
            $router->named('missing')
        );
    }

    public function testIgnoresUriQueryString(): void
    {
        $router = $this->createRouter();

        $route = $router->get(
            '/users',
            'UserController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request(
                    'GET',
                    '/users?page=2'
                )
            )->route()
        );
    }

    public function testStaticRouteTakesPrecedence(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users/{id}',
            'UserController'
        );

        $route = $router->get(
            '/users/create',
            'CreateUserController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request(
                    'GET',
                    '/users/create'
                )
            )->route()
        );
    }

    public function testThrowsWhenRouteDoesNotExist(): void
    {
        $router = $this->createRouter();

        $this->expectException(
            RouteNotFoundException::class
        );

        $router->match(
            $this->request('GET', '/missing')
        );
    }

    public function testThrowsWhenConstraintDoesNotMatch(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users/{id}',
            'UserController',
            null,
            ['id' => '[0-9]+']
        );

        $this->expectException(
            RouteNotFoundException::class
        );

        $router->match(
            $this->request('GET', '/users/abc')
        );
    }

    public function testThrowsForUnsupportedMethod(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users',
            'UserController'
        );

        $this->expectException(
            MethodNotAllowedException::class
        );

        $router->match(
            $this->request('POST', '/users')
        );
    }

    public function testReturnsAllowedMethods(): void
    {
        $router = $this->createRouter();

        $router->get('/users', 'ListController');
        $router->post('/users', 'CreateController');

        try {
            $router->match(
                $this->request('DELETE', '/users')
            );

            self::fail(
                'Expected MethodNotAllowedException.'
            );
        } catch (MethodNotAllowedException $exception) {
            self::assertSame(
                ['GET', 'HEAD', 'POST'],
                $exception->allowedMethods()
            );

            self::assertSame(
                405,
                $exception->getCode()
            );
        }
    }

    public function testSupportsHeadFallback(): void
    {
        $router = $this->createRouter();

        $route = $router->get(
            '/',
            'HomeController'
        );

        self::assertSame(
            $route,
            $router->match(
                $this->request('HEAD', '/')
            )->route()
        );
    }

    public function testPrefersExplicitHeadRoute(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/',
            'HomeController'
        );

        $head = $router->map(
            ['HEAD'],
            '/',
            'HeadController'
        );

        self::assertSame(
            $head,
            $router->match(
                $this->request('HEAD', '/')
            )->route()
        );
    }

    public function testStaticPathReservesItsMethods(): void
    {
        $router = $this->createRouter();

        $router->post(
            '/users/{id}',
            'DynamicController'
        );

        $router->get(
            '/users/create',
            'StaticController'
        );

        $this->expectException(
            MethodNotAllowedException::class
        );

        $router->match(
            $this->request(
                'POST',
                '/users/create'
            )
        );
    }

    public function testPreservesTrailingSlashSemantics(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users',
            'UserController'
        );

        $this->expectException(
            RouteNotFoundException::class
        );

        $router->match(
            $this->request('GET', '/users/')
        );
    }

    public function testRouteMatchesAreIndependent(): void
    {
        $router = $this->createRouter();

        $router->get(
            '/users/{id}',
            'UserController'
        );

        $first = $router->match(
            $this->request('GET', '/users/1')
        );

        $second = $router->match(
            $this->request('GET', '/users/2')
        );

        self::assertSame('1', $first->parameter('id'));
        self::assertSame('2', $second->parameter('id'));

        self::assertSame(
            $first->route(),
            $second->route()
        );

        self::assertNotSame($first, $second);
    }
}
