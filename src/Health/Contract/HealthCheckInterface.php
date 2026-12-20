<?php

declare(strict_types=1);

namespace Careminate\Health\Contract;

interface HealthCheckInterface
{
    public function check(): bool;
}
