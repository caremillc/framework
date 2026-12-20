<?php

declare(strict_types=1);

namespace Careminate\Queue;

final readonly class JobFactory
{
    public function __construct(private JobRegistry $registry)
    {
    }

    /** @param array<string, mixed> $payload */
    public function make(string $name, #[\SensitiveParameter] array $payload, ?RetryPolicy $policy = null): JobEnvelope
    {
        $this->registry->handler($name);
        return new JobEnvelope(bin2hex(random_bytes(16)), $name, JobPayload::encode($payload), 0, $policy ?? new RetryPolicy());
    }
}
