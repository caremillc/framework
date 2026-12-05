<?php

declare(strict_types=1);

namespace Careminate\Routing;

use InvalidArgumentException;
use Psr\Http\Server\MiddlewareInterface;

final class RouteGroup
{
    /**
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        private readonly string $prefix = '',
        private readonly string $name = '',
        private readonly array $constraints = [],
        private readonly array $middleware = []
    ) {
        if (
            $prefix !== ''
            && (
                !str_starts_with($prefix, '/')
                || str_contains($prefix, '?')
                || str_contains($prefix, '#')
            )
        ) {
            throw new InvalidArgumentException(
                'Route group prefix must be an absolute URI path.'
            );
        }
    }

    /**
     * @param array{
     *     prefix?: string,
     *     name?: string,
     *     constraints?: array<string, string>,
     *     middleware?: list<MiddlewareInterface|class-string<MiddlewareInterface>>
     * } $attributes
     */
    public static function fromArray(
        array $attributes
    ): self {
        return new self(
            $attributes['prefix'] ?? '',
            $attributes['name'] ?? '',
            $attributes['constraints'] ?? [],
            $attributes['middleware'] ?? []
        );
    }

    public function merge(self $group): self
    {
        return new self(
            self::joinPaths(
                $this->prefix,
                $group->prefix
            ),
            $this->name . $group->name,
            array_replace(
                $this->constraints,
                $group->constraints
            ),
            [
                ...$this->middleware,
                ...$group->middleware,
            ]
        );
    }

    public function applyPath(string $path): string
    {
        if (!str_starts_with($path, '/')) {
            throw new InvalidArgumentException(
                'Route path must be absolute.'
            );
        }

        if ($this->prefix === '') {
            return $path;
        }

        if ($path === '/') {
            return rtrim($this->prefix, '/') ?: '/';
        }

        return rtrim($this->prefix, '/') . $path;
    }

    public function applyName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        if (trim($name) === '') {
            throw new InvalidArgumentException(
                'Route name cannot be empty.'
            );
        }

        return $this->name . $name;
    }

    /**
     * @param array<string, string> $constraints
     * @return array<string, string>
     */
    public function applyConstraints(
        string $path,
        array $constraints
    ): array {
        preg_match_all(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            $path,
            $matches
        );

        $inherited = array_intersect_key(
            $this->constraints,
            array_fill_keys($matches[1], true)
        );

        return array_replace(
            $inherited,
            $constraints
        );
    }

    /**
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     * @return list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    public function applyMiddleware(
        array $middleware
    ): array {
        return [
            ...$this->middleware,
            ...$middleware,
        ];
    }

    private static function joinPaths(
        string $parent,
        string $child
    ): string {
        if ($child === '') {
            return $parent;
        }

        if ($parent === '') {
            return $child;
        }

        return rtrim($parent, '/')
            . '/'
            . ltrim($child, '/');
    }
}
