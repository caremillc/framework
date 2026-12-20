<?php

declare(strict_types=1);

namespace Careminate\Deployment\Contract;

interface DeploymentCheckInterface
{
    public function check(): bool;
}
