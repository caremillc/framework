<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

final readonly class TaskResult
{
    public function __construct(public string $name, public TaskStatus $status)
    {
    }
}
