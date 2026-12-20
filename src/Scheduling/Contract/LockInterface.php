<?php

declare(strict_types=1);

namespace Careminate\Scheduling\Contract;

use Careminate\Scheduling\TaskStatus;
use Closure;

interface LockInterface
{
    /** @param Closure(): void $task */
    public function execute(string $name, int $minute, Closure $task): TaskStatus;
}
