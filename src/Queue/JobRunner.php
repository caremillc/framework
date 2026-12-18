<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\JobInterface;

final readonly class JobRunner
{
    /** @param \Closure(class-string<JobInterface>): JobInterface $resolve */
    public function __construct(private JobRegistry $registry, private \Closure $resolve)
    {
    }
    public function run(JobEnvelope $job): void
    {
        ($this->resolve)($this->registry->handler($job->name))->handle($job->payload());
    }
}
