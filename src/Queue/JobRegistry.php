<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Exception\QueueException;

final class JobRegistry
{
    /** @var array<string, class-string<JobInterface>> */
    private array $jobs = [];

    public function register(string $name, string $handler): void
    {
        if (preg_match('/\A[a-z][a-z0-9_.-]{0,99}\z/', $name) !== 1 || isset($this->jobs[$name])) {
            throw new QueueException('Invalid or duplicate job name.');
        }
        if (!is_a($handler, JobInterface::class, true) || !(new \ReflectionClass($handler))->isInstantiable()) {
            throw new QueueException('Job handler must implement the job contract and be concrete.');
        }
        /** @var class-string<JobInterface> $handler */
        $this->jobs[$name] = $handler;
    }

    /** @return class-string<JobInterface> */
    public function handler(string $name): string
    {
        return $this->jobs[$name] ?? throw new QueueException('Unknown job.');
    }
}
