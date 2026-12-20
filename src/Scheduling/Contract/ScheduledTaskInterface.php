<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Contract;

interface ScheduledTaskInterface
{
    public function run(): void;
}
