<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Closure;
use Psr\Http\Message\ServerRequestInterface;

final class Router implements RouterInterface
{
    public function __construct(
        private readonly RouteCollection $collection
    ) {
    }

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
    ): Route {
        $route = new Route(
            $methods,
            $path,
            $handler,
            $name,
            $constraints
        );

        $this->collection->add($route);

        return $route;
    }

    /**
     * @param array<string, string> $constraints
     */
    public function get(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route {
        return $this->map(
            ['GET'],
            $path,
            $handler,
            $name,
            $constraints
        );
    }

    /**
     * @param array<string, string> $constraints
     */
    public function post(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route {
        return $this->map(
            ['POST'],
            $path,
            $handler,
            $name,
            $constraints
        );
    }

    /**
     * @param array<string, string> $constraints
     */
    public function delete(
        string $path,
        Closure|string $handler,
        ?string $name = null,
        array $constraints = []
    ): Route {
        return $this->map(
            ['DELETE'],
            $path,
            $handler,
            $name,
            $constraints
        );
    }

    public function match(
        ServerRequestInterface $request
    ): RouteMatch {
        $method = strtoupper($request->getMethod());

        $path = $request->getUri()->getPath();

        if ($path === '') {
            $path = '/';
        }

        $static = [];
        $dynamic = [];

        foreach ($this->collection->all() as $route) {
            $parameters = $route->matchPath($path);

            if ($parameters === null) {
                continue;
            }

            $match = new RouteMatch(
                $route,
                $parameters
            );

            if ($route->isStatic()) {
                $static[] = $match;
            } else {
                $dynamic[] = $match;
            }
        }

        $matches = $static !== []
            ? $static
            : $dynamic;

        if ($matches === []) {
            throw new RouteNotFoundException($path);
        }

        foreach ($matches as $match) {
            if ($match->route()->supportsMethod($method)) {
                return $match;
            }
        }

        if ($method === 'HEAD') {
            foreach ($matches as $match) {
                if ($match->route()->supportsMethod('GET')) {
                    return $match;
                }
            }
        }

        $allowed = [];

        foreach ($matches as $match) {
            foreach ($match->route()->methods() as $allowedMethod) {
                $allowed[] = $allowedMethod;

                if ($allowedMethod === 'GET') {
                    $allowed[] = 'HEAD';
                }
            }
        }

        throw new MethodNotAllowedException(
            array_values(array_unique($allowed))
        );
    }

    public function named(string $name): ?Route
    {
        return $this->collection->named($name);
    }

    /**
     * @return list<Route>
     */
    public function routes(): array
    {
        return $this->collection->all();
    }
}
