<?php

declare(strict_types=1);

namespace Careminate\Queue\Driver;

use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRunner;
use Careminate\Queue\RetryPolicy;

final readonly class SyncDriver implements QueueInterface
{
    public function __construct(private JobFactory $factory, private JobRunner $runner)
    {
    }
    /** @param array<string, mixed> $payload */
    public function dispatch(string $name, array $payload = [], int $delay = 0, ?RetryPolicy $policy = null): string
    {
        if ($delay !== 0) {
            throw new \InvalidArgumentException('Sync jobs cannot be delayed.');
        }
        $job = $this->factory->make($name, $payload, $policy);
        $this->runner->run($job);
        return $job->id;
    }
}
