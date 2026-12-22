<?php

declare(strict_types=1);

namespace Careminate\Testing\Fake;

use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\JobEnvelope;
use Careminate\Queue\JobFactory;
use Careminate\Queue\RetryPolicy;
use InvalidArgumentException;

final class FakeQueue implements QueueInterface
{
    /** @var list<array{job: JobEnvelope, delay: int}> */
    private array $jobs = [];
    public function __construct(private readonly JobFactory $factory)
    {
    }
    /** @param array<string, mixed> $payload */
    public function dispatch(string $name, array $payload = [], int $delay = 0, ?RetryPolicy $policy = null): string
    {
        if ($delay < 0) {
            throw new InvalidArgumentException('Invalid delay.');
        }
        $job = $this->factory->make($name, $payload, $policy);
        $this->jobs[] = ['job' => $job, 'delay' => $delay];
        return $job->id;
    }
    /** @return list<array{job: JobEnvelope, delay: int}> */
    public function jobs(): array
    {
        return $this->jobs;
    }
    public function clear(): void
    {
        $this->jobs = [];
    }
}
