<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Exception\QueueException;

final class JobRegistry
{
    /** @var array<string, class-string<JobInterface>> */
    private array $jobs = [];
    /** @param class-string<JobInterface> $handler */
    public function register(string $name, string $handler): void
    {
        if (preg_match('/\A[a-z][a-z0-9_.-]{0,99}\z/', $name) !== 1 || isset($this->jobs[$name])) {
            throw new QueueException('Invalid or duplicate job name.');
        }
        if (!(new \ReflectionClass($handler))->isInstantiable()) {
            throw new QueueException('Job handler must be concrete.');
        }
        $this->jobs[$name] = $handler;
    }
    /** @return class-string<JobInterface> */
    public function handler(string $name): string
    {
        return $this->jobs[$name] ?? throw new QueueException('Unknown job.');
    }
}
