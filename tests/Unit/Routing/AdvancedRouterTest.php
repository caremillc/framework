<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\DuplicateRouteException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Routing\RouteCollection;
use Careminate\Routing\RouteMatch;
use Careminate\Routing\Router;
use Careminate\Tests\Fixtures\Routing\RouteHeaderMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AdvancedRouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router(
            new RouteCollection()
        );
    }

    private function match(
        string $method,
        string $path
    ): RouteMatch {
        return $this->router->match(
            new Psr17Factory()
                ->createServerRequest(
                    $method,
                    $path
                )
        );
    }

    public function testRegistersPutRoute(): void
    {
        $route = $this->router->put(
            '/users/42',
            static fn (): string => 'Updated'
        );

        self::assertSame(
            $route,
            $this->match(
                'PUT',
                '/users/42'
            )->route()
        );
    }

    public function testRegistersPatchRoute(): void
    {
        $route = $this->router->patch(
            '/users/42',
            static fn (): string => 'Patched'
        );

        self::assertSame(
            $route,
            $this->match(
                'PATCH',
                '/users/42'
            )->route()
        );
    }

    public function testRegistersOptionsRoute(): void
    {
        $route = $this->router->options(
            '/users',
            static fn (): null => null
        );

        self::assertSame(
            $route,
            $this->match(
                'OPTIONS',
                '/users'
            )->route()
        );
    }

    public function testExplicitHeadRouteTakesPrecedence(): void
    {
        $this->router->get(
            '/health',
            static fn (): string => 'GET'
        );

        $head = $this->router->head(
            '/health',
            static fn (): string => 'HEAD'
        );

        self::assertSame(
            $head,
            $this->match(
                'HEAD',
                '/health'
            )->route()
        );
    }

    public function testAppliesGroupPrefixAndName(): void
    {
        $this->router->group(
            [
                'prefix' => '/api',
                'name' => 'api.',
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/users',
                    static fn (): string => 'Users',
                    'users.index'
                );
            }
        );

        $route = $this->router->named(
            'api.users.index'
        );

        self::assertNotNull($route);

        self::assertSame(
            '/api/users',
            $route->path()
        );
    }

    public function testSupportsNestedGroups(): void
    {
        $this->router->group(
            [
                'prefix' => '/api',
                'name' => 'api.',
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->group(
                    [
                        'prefix' => '/v1',
                        'name' => 'v1.',
                    ],
                    static function (
                        RouterInterface $router
                    ): void {
                        $router->get(
                            '/users/{id}',
                            static fn (): string => 'User',
                            'users.show'
                        );
                    }
                );
            }
        );

        $match = $this->match(
            'GET',
            '/api/v1/users/42'
        );

        self::assertSame(
            'api.v1.users.show',
            $match->route()->name()
        );

        self::assertSame(
            '42',
            $match->parameter('id')
        );
    }

    public function testSupportsGroupRootRoute(): void
    {
        $this->router->group(
            ['prefix' => '/admin/'],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/',
                    static fn (): string => 'Admin'
                );
            }
        );

        self::assertSame(
            '/admin',
            $this->match(
                'GET',
                '/admin'
            )->route()->path()
        );
    }

    public function testInheritsGroupConstraints(): void
    {
        $this->router->group(
            [
                'prefix' => '/users',
                'constraints' => [
                    'id' => '[0-9]+',
                ],
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/{id}',
                    static fn (): string => 'User'
                );
            }
        );

        self::assertSame(
            '42',
            $this->match(
                'GET',
                '/users/42'
            )->parameter('id')
        );

        $this->expectException(
            RouteNotFoundException::class
        );

        $this->match(
            'GET',
            '/users/invalid'
        );
    }

    public function testRouteConstraintsOverrideGroupConstraints(): void
    {
        $this->router->group(
            [
                'constraints' => [
                    'id' => '[0-9]+',
                ],
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/users/{id}',
                    static fn (): string => 'User',
                    null,
                    ['id' => '[a-z]+']
                );
            }
        );

        self::assertSame(
            'example',
            $this->match(
                'GET',
                '/users/example'
            )->parameter('id')
        );
    }

    public function testIgnoresUnusedInheritedConstraints(): void
    {
        $this->router->group(
            [
                'constraints' => [
                    'id' => '[0-9]+',
                ],
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/users',
                    static fn (): string => 'Users'
                );
            }
        );

        self::assertSame(
            '/users',
            $this->match(
                'GET',
                '/users'
            )->route()->path()
        );
    }

    public function testInheritsMiddlewareInRegistrationOrder(): void
    {
        $parent = new RouteHeaderMiddleware(
            'parent'
        );

        $child = new RouteHeaderMiddleware(
            'child'
        );

        $local = new RouteHeaderMiddleware(
            'local'
        );

        $this->router->group(
            ['middleware' => [$parent]],
            static function (
                RouterInterface $router
            ) use ($child, $local): void {
                $router->group(
                    ['middleware' => [$child]],
                    static function (
                        RouterInterface $router
                    ) use ($local): void {
                        $router->get(
                            '/users',
                            static fn (): string => 'Users',
                            null,
                            [],
                            [$local]
                        );
                    }
                );
            }
        );

        self::assertSame(
            [$parent, $child, $local],
            $this->match(
                'GET',
                '/users'
            )->route()->middleware()
        );
    }

    public function testRestoresGroupContextAfterRegistration(): void
    {
        $this->router->group(
            [
                'prefix' => '/api',
                'name' => 'api.',
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/users',
                    static fn (): string => 'Users',
                    'users'
                );
            }
        );

        $route = $this->router->get(
            '/health',
            static fn (): string => 'Health',
            'health'
        );

        self::assertSame(
            '/health',
            $route->path()
        );

        self::assertSame(
            'health',
            $route->name()
        );
    }

    public function testRestoresGroupContextAfterException(): void
    {
        try {
            $this->router->group(
                ['prefix' => '/broken'],
                static function (
                    RouterInterface $router
                ): void {
                    throw new RuntimeException(
                        'Registration failed.'
                    );
                }
            );

            self::fail(
                'Registration exception was not propagated.'
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Registration failed.',
                $exception->getMessage()
            );
        }

        $route = $this->router->get(
            '/health',
            static fn (): string => 'Health'
        );

        self::assertSame(
            '/health',
            $route->path()
        );
    }

    public function testRejectsEquivalentDynamicRoutes(): void
    {
        $this->router->get(
            '/users/{id}',
            static fn (): string => 'First'
        );

        $this->expectException(
            DuplicateRouteException::class
        );

        $this->router->get(
            '/users/{identifier}',
            static fn (): string => 'Second'
        );
    }

    public function testAllowsEquivalentPathsForDifferentMethods(): void
    {
        $first = $this->router->get(
            '/users/{id}',
            static fn (): string => 'First'
        );

        $second = $this->router->post(
            '/users/{identifier}',
            static fn (): string => 'Second'
        );

        self::assertSame(
            $first,
            $this->match(
                'GET',
                '/users/42'
            )->route()
        );

        self::assertSame(
            $second,
            $this->match(
                'POST',
                '/users/42'
            )->route()
        );
    }
}
