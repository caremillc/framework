<?php

declare(strict_types=1);

namespace Careminate\Health\Check;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Health\Contract\HealthCheckInterface;

final readonly class DatabaseCheck implements HealthCheckInterface
{
    public function __construct(private ConnectionManagerInterface $connections)
    {
    }
    public function check(): bool
    {
        $value = $this->connections->connection()->scalar('SELECT 1');
        return $value === 1 || $value === '1';
    }
}
