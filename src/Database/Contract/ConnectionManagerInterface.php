<?php

declare(strict_types=1);

namespace Careminate\Database\Contract;

interface ConnectionManagerInterface
{
    public function connection(
        ?string $name = null
    ): ConnectionInterface;

    public function disconnect(
        ?string $name = null
    ): void;

    public function disconnectAll(): void;
}
