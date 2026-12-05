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
    private array $named = [];

    public function add(Route $route): void
    {
        $name = $route->name();

        if ($name !== null && isset($this->named[$name])) {
            throw new DuplicateRouteException(
                sprintf(
                    'Route name "%s" is already registered.',
                    $name
                )
            );
        }

        foreach ($this->routes as $existing) {
            $samePath =
                $existing->path() === $route->path();

            $sameSignature =
                $existing->matchingSignature()
                === $route->matchingSignature();

            if (!$samePath && !$sameSignature) {
                continue;
            }

            $overlappingMethods = array_intersect(
                $existing->methods(),
                $route->methods()
            );

            if ($overlappingMethods !== []) {
                throw new DuplicateRouteException(
                    sprintf(
                        'Duplicate route "%s" for HTTP methods [%s].',
                        $route->path(),
                        implode(', ', $overlappingMethods)
                    )
                );
            }
        }

        $this->routes[] = $route;

        if ($name !== null) {
            $this->named[$name] = $route;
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
        return $this->named[$name] ?? null;
    }

    public function hasNamed(string $name): bool
    {
        return isset($this->named[$name]);
    }

    public function count(): int
    {
        return count($this->routes);
    }
}
