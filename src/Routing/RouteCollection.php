<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Routing\Exception\DuplicateRouteException;

final class RouteCollection
{
    /**
     * @var list<Route>
     */
    private array $routes = [];

    /**
     * @var array<string, Route>
     */
    private array $namedRoutes = [];

    public function add(Route $route): void
    {
        $name = $route->name();

        if (
            $name !== null
            && isset($this->namedRoutes[$name])
        ) {
            throw new DuplicateRouteException(
                sprintf(
                    'Route name "%s" is already registered.',
                    $name
                )
            );
        }

        foreach ($this->routes as $existing) {
            if ($existing->path() !== $route->path()) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($existing->supportsMethod($method)) {
                    throw new DuplicateRouteException(
                        sprintf(
                            'Route "%s %s" is already registered.',
                            $method,
                            $route->path()
                        )
                    );
                }
            }
        }

        $this->routes[] = $route;

        if ($name !== null) {
            $this->namedRoutes[$name] = $route;
        }
    }

    /**
     * @return list<Route>
     */
    public function all(): array
    {
        return $this->routes;
    }

    public function named(string $name): ?Route
    {
        return $this->namedRoutes[$name] ?? null;
    }

    public function hasNamed(string $name): bool
    {
        return isset($this->namedRoutes[$name]);
    }

    public function count(): int
    {
        return count($this->routes);
    }
}
