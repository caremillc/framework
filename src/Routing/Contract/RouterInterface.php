<?php

declare(strict_types=1);

namespace Careminate\Routing\Contract;

use Careminate\Routing\Route;
use Careminate\Routing\RouteMatch;
use Closure;
use Psr\Http\Message\ServerRequestInterface;

interface RouterInterface
{
    /**
     * @param non-empty-list<string> $methods
     * @param array<string, string> $constraints
     */
    public function map(
        array $methods,
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route;

    /**
     * @param array<string, string> $constraints
     */
    public function get(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route;

    /**
     * @param array<string, string> $constraints
     */
    public function post(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route;

    /**
     * @param array<string, string> $constraints
     */
    public function delete(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route;

    public function match(
        ServerRequestInterface $request
    ): RouteMatch;

    public function named(string $name): ?Route;

    /**
     * @return list<Route>
     */
    public function routes(): array;
}
