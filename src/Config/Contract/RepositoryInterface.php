<?php

declare(strict_types=1);

namespace Careminate\Config\Contract;

interface RepositoryInterface
{
    public function has(string $key): bool;

    public function get(
        string $key,
        mixed $default = null
    ): mixed;

    public function set(
        string $key,
        mixed $value
    ): void;

    public function forget(string $key): void;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;
}
