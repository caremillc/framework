<?php

declare(strict_types=1);

namespace Careminate\Queue\Driver;

use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\Contract\QueueStoreInterface;
use Careminate\Queue\JobFactory;
use Careminate\Queue\RetryPolicy;

final readonly class DatabaseDriver implements QueueInterface
{
    public function __construct(private JobFactory $factory, private QueueStoreInterface $store)
    {
    }
    /** @param array<string, mixed> $payload */
    public function dispatch(string $name, array $payload = [], int $delay = 0, ?RetryPolicy $policy = null): string
    {
        if ($delay < 0 || $delay > 31536000) {
            throw new \InvalidArgumentException('Invalid job delay.');
        }
        $job = $this->factory->make($name, $payload, $policy);
        $this->store->push($job, time() + $delay);
        return $job->id;
    }
}
