<?php

declare(strict_types=1);

namespace Careminate\Session\Contract;

interface SessionStoreInterface
{
    /** @return array<string, mixed> */
    public function start(): array;
    public function regenerate(): void;
    /** @param array<string, mixed> $data */
    public function commit(array $data): void;
    public function abort(): void;
}
