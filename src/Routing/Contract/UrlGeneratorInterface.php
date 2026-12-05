<?php

declare(strict_types=1);

namespace Careminate\Routing\Contract;

interface UrlGeneratorInterface
{
    /**
     * @param array<string, string|int> $parameters
     * @param array<string, scalar|null> $query
     */
    public function route(
        string $name,
        array $parameters = [],
        array $query = []
    ): string;
}
