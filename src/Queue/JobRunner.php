<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Exception\QueueException;

final readonly class JobRunner
{
    /** @param \Closure(class-string<JobInterface>): JobInterface $resolve */
    public function __construct(private JobRegistry $registry, private \Closure $resolve)
    {
    }

    public function run(#[\SensitiveParameter] JobEnvelope $job): void
    {
        if ($job->attempts < 0 || $job->attempts > $job->policy->attempts) {
            throw new QueueException('Invalid job attempt count.');
        }
        $class = $this->registry->handler($job->name);
        $payload = $job->payload();
        $handler = ($this->resolve)($class);
        if (!$handler instanceof $class) {
            throw new QueueException('Incorrect job handler resolution.');
        }
        $handler->handle($payload);
    }
}
