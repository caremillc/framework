<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Closure;
use InvalidArgumentException;
use Psr\Http\Server\MiddlewareInterface;

final class Route
{
    /**
     * @var non-empty-list<string>
     */
    private readonly array $methods;

    /**
     * @var list<string>
     */
    private readonly array $segments;

    /**
     * @var array<string, string>
     */
    private readonly array $patterns;

    /**
     * @param non-empty-list<string> $methods
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $constraints
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        array $methods,
        private readonly string $path,
        private readonly Closure|string|array $handler,
        private readonly ?string $name = null,
        array $constraints = [],
        private readonly array $middleware = []
    ) {
        if (
            !str_starts_with($path, '/')
            || str_contains($path, '?')
            || str_contains($path, '#')
        ) {
            throw new InvalidArgumentException(
                'A route path must be an absolute URI path.'
            );
        }

        if ($name !== null && trim($name) === '') {
            throw new InvalidArgumentException(
                'A route name cannot be empty.'
            );
        }

        if (is_string($handler) && trim($handler) === '') {
            throw new InvalidArgumentException(
                'A route handler cannot be empty.'
            );
        }


        if (is_array($handler)) {
            $this->validateControllerHandler($handler);
        }
        $normalized = [];

        foreach ($methods as $method) {
            $method = strtoupper($method);

            if (
                preg_match(
                    '/^[A-Z][A-Z0-9_-]*$/D',
                    $method
                ) !== 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid HTTP route method.'
                );
            }

            $normalized[$method] = $method;
        }

        $this->methods = array_values($normalized);

        $this->segments = $path === '/'
            ? []
            : explode('/', substr($path, 1));

        $patterns = [];

        foreach ($this->segments as $segment) {
            if (
                preg_match(
                    '/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/D',
                    $segment,
                    $matches
                ) === 1
            ) {
                $parameter = $matches[1];

                if (isset($patterns[$parameter])) {
                    throw new InvalidArgumentException(
                        sprintf(
                            'Duplicate route parameter "%s".',
                            $parameter
                        )
                    );
                }

                $constraint = $constraints[$parameter]
                    ?? '[^/]+';

                $pattern = '~\A(?:'
                    . $constraint
                    . ')\z~D';

                if (@preg_match($pattern, '') === false) {
                    throw new InvalidArgumentException(
                        sprintf(
                            'Invalid constraint for route parameter "%s".',
                            $parameter
                        )
                    );
                }

                $patterns[$parameter] = $pattern;

                continue;
            }

            if (
                str_contains($segment, '{')
                || str_contains($segment, '}')
            ) {
                throw new InvalidArgumentException(
                    'Invalid route parameter declaration.'
                );
            }
        }

        foreach ($constraints as $parameter => $constraint) {
            if (!isset($patterns[$parameter])) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Constraint references unknown parameter "%s".',
                        $parameter
                    )
                );
            }
        }

        $this->patterns = $patterns;
    }

    /**
     * @param array<array-key, mixed> $handler
     */
    private function validateControllerHandler(
        array $handler
    ): void {
        if (
            !array_is_list($handler)
            || count($handler) !== 2
            || !is_string($handler[0])
            || !is_string($handler[1])
            || trim($handler[0]) === ''
            || trim($handler[1]) === ''
        ) {
            throw new InvalidArgumentException(
                'Controller handler must contain a class and action.'
            );
        }
    }
    /**
     * @return non-empty-list<string>
     */
    public function methods(): array
    {
        return $this->methods;
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return Closure|string|array{0: string, 1: string}
     */
    public function handler(): Closure|string|array
    {
        return $this->handler;
    }

    public function name(): ?string
    {
        return $this->name;
    }

    public function isStatic(): bool
    {
        return $this->patterns === [];
    }

    public function supportsMethod(string $method): bool
    {
        return in_array(
            strtoupper($method),
            $this->methods,
            true
        );
    }

    /**
     * @return array<string, string>|null
     */
    public function matchPath(string $path): ?array
    {
        if ($this->isStatic()) {
            return $this->path === $path
                ? []
                : null;
        }

        if (!str_starts_with($path, '/')) {
            return null;
        }

        $segments = $path === '/'
            ? []
            : explode('/', substr($path, 1));

        if (count($segments) !== count($this->segments)) {
            return null;
        }

        $parameters = [];

        foreach ($this->segments as $index => $segment) {
            $value = $segments[$index];

            if (!str_starts_with($segment, '{')) {
                if ($segment !== $value) {
                    return null;
                }

                continue;
            }

            $parameter = substr($segment, 1, -1);

            $value = rawurldecode($value);

            if (
                $value === ''
                || str_contains($value, '/')
                || str_contains($value, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $value) !== 0
            ) {
                return null;
            }

            if (
                preg_match(
                    $this->patterns[$parameter],
                    $value
                ) !== 1
            ) {
                return null;
            }

            $parameters[$parameter] = $value;
        }

        return $parameters;
    }

    /**
     * @return list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    public function middleware(): array
    {
        return $this->middleware;
    }

    /**
     * @return list<string>
     */
    public function parameterNames(): array
    {
        preg_match_all(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            $this->path(),
            $matches
        );

        return $matches[1];
    }


    /**
     * @return list<array{
     *     literal?: string,
     *     pattern?: string
     * }>
     */
    public function matchingSignature(): array
    {
        $signature = [];

        $segments = explode('/', $this->path());

        foreach ($segments as $segment) {
            if (
                preg_match(
                    '/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/D',
                    $segment,
                    $matches
                ) === 1
            ) {
                $signature[] = [
                    'pattern' => $this->patterns[$matches[1]],
                ];

                continue;
            }

            $signature[] = [
                'literal' => $segment,
            ];
        }

        return $signature;
    }

}
