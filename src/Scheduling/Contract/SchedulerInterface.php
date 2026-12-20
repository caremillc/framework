<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Contract;

use Careminate\Scheduling\TaskResult;
use DateTimeImmutable;

interface SchedulerInterface
{
    /** @return list<TaskResult> */
    public function run(?DateTimeImmutable $now = null): array;
}
