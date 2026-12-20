<?php

declare(strict_types=1);

namespace Careminate\Health\Contract;

use Careminate\Health\HealthReport;

interface HealthManagerInterface
{
    public function report(): HealthReport;
}
