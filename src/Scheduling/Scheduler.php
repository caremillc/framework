<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

use Careminate\Scheduling\Contract\LockInterface;
use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Careminate\Scheduling\Contract\SchedulerInterface;
use Closure;
use DateTimeImmutable;

final readonly class Scheduler implements SchedulerInterface
{
    /** @param Closure(class-string<ScheduledTaskInterface>): ScheduledTaskInterface $resolve */
    public function __construct(private Schedule $schedule, private LockInterface $lock, private Closure $resolve)
    {
    }
    /** @return list<TaskResult> */
    public function run(?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable();
        $minute = intdiv($now->getTimestamp(), 60);
        $results = [];
        foreach ($this->schedule->tasks() as $task) {
            try {
                if (!$task->frequency->isDue($now)) {
                    continue;
                }
                $status = $this->lock->execute($task->name, $minute, function () use ($task): void {
                    if ($task->handler instanceof Closure) {
                        ($task->handler)();
                        return;
                    }
                    ($this->resolve)($task->handler)->run();
                });
            } catch (\Throwable) {
                $status = TaskStatus::Failed;
            }
            $results[] = new TaskResult($task->name, $status);
        }
        return $results;
    }
}
