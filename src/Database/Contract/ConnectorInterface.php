<?php

declare(strict_types=1);

namespace Careminate\Database\Contract;

use PDO;

interface ConnectorInterface
{
    /**
     * @param array<array-key, mixed> $configuration
     */
    public function connect(
        array $configuration
    ): PDO;
}
