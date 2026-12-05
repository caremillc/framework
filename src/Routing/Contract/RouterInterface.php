<?php

declare(strict_types=1);

namespace Careminate\Routing\Contract;

use Careminate\Routing\Route;
use Careminate\Routing\RouteMatch;
use Closure;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;

interface RouterInterface
{
    /**
     * @param non-empty-list<string> $methods
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function map(
        array $methods,
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function get(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function post(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function put(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function patch(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function delete(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function options(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function head(
        string $path,
        Closure|string|array $handler,
        ?string $name = null,
        array $constraints = [],
        array $middleware = []
    ): Route;

    /**
     * @param array{
     *     prefix?: string,
     *     name?: string,
     *     constraints?: array<string, string>,
     *     middleware?: list<MiddlewareInterface|class-string<MiddlewareInterface>>
     * } $attributes
     * @param Closure(RouterInterface): void $routes
     */
    public function group(
        array $attributes,
        Closure $routes
    ): void;

    public function match(
        ServerRequestInterface $request
    ): RouteMatch;

    public function named(string $name): ?Route;

    /**
     * @return list<Route>
     */
    public function routes(): array;
}
