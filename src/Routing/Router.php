<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Closure;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;

final class Router implements RouterInterface
{
    /**
     * @var list<RouteGroup>
     */
    private array $groups = [];

    public function __construct(
        private readonly RouteCollection $collection
    ) {
    }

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
    ): Route {
        $group = $this->currentGroup();

        $path = $group->applyPath($path);

        $route = new Route(
            $methods,
            $path,
            $handler,
            $group->applyName($name),
            $group->applyConstraints(
                $path,
                $constraints
            ),
            $group->applyMiddleware(
                $middleware
            )
        );

        $this->collection->add($route);

        return $route;
    }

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
    ): Route {
        return $this->map(
            ['GET'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['POST'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['PUT'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['PATCH'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['DELETE'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['OPTIONS'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
        );
    }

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
    ): Route {
        return $this->map(
            ['HEAD'],
            $path,
            $handler,
            $name,
            $constraints,
            $middleware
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
    ): void {
        $group = $this->currentGroup()->merge(
            RouteGroup::fromArray($attributes)
        );

        $this->groups[] = $group;

        try {
            $routes($this);
        } finally {
            array_pop($this->groups);
        }
    }

    private function currentGroup(): RouteGroup
    {
        $group = end($this->groups);

        return $group === false
            ? new RouteGroup()
            : $group;
    }
}
