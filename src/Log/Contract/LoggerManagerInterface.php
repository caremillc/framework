<?php

declare(strict_types=1);

namespace Careminate\Log\Contract;

use Psr\Log\LoggerInterface;

interface LoggerManagerInterface
{
    public function channel(
        ?string $name = null
    ): LoggerInterface;
}
