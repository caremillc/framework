<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

use Careminate\Scheduling\Exception\SchedulingException;

final class Schedule
{
    /** @var array<string, ScheduledTask> */
    private array $tasks = [];
    public function add(ScheduledTask $task): void
    {
        if (isset($this->tasks[$task->name])) {
            throw new SchedulingException('Duplicate task name.');
        }
        $this->tasks[$task->name] = $task;
    }
    /** @return list<ScheduledTask> */
    public function tasks(): array
    {
        return array_values($this->tasks);
    }
}
