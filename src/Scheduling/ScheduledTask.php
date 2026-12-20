<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Careminate\Scheduling\Exception\SchedulingException;
use Closure;

final readonly class ScheduledTask
{
    /** @param (Closure(): void)|class-string<ScheduledTaskInterface> $handler */
    public function __construct(public string $name, public Frequency $frequency, public Closure|string $handler)
    {
        if (preg_match('/\A[a-z][a-z0-9_.-]{0,99}\z/', $name) !== 1) {
            throw new SchedulingException('Invalid task name.');
        }
    }
}
