<?php

declare(strict_types=1);

namespace Careminate\Environment\Contract;

interface RepositoryInterface
{
    public function has(string $key): bool;

    public function get(
        string $key,
        ?string $default = null
    ): ?string;

    public function boolean(
        string $key,
        bool $default = false
    ): bool;

    public function integer(
        string $key,
        int $default = 0
    ): int;
}
