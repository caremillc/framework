<?php

declare(strict_types=1);

namespace Careminate\Deployment\Contract;

use Careminate\Deployment\DeploymentReport;

interface DeploymentManagerInterface
{
    public function report(): DeploymentReport;
}
