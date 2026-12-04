<?php

declare(strict_types=1);

namespace Careminate\Routing;

final readonly class RouteMatch
{
    /**
     * @param array<string, string> $parameters
     */
    public function __construct(
        private Route $route,
        private array $parameters = []
    ) {
    }

    public function route(): Route
    {
        return $this->route;
    }

    /**
     * @return array<string, string>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    public function parameter(
        string $name,
        ?string $default = null
    ): ?string {
        return $this->parameters[$name] ?? $default;
    }

    public function hasParameter(string $name): bool
    {
        return array_key_exists(
            $name,
            $this->parameters
        );
    }
}
