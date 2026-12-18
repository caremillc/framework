<?php

declare(strict_types=1);

namespace Careminate\Queue\Contract;

use Careminate\Queue\RetryPolicy;

interface QueueInterface
{
    /** @param array<string, mixed> $payload */
    public function dispatch(string $name, array $payload = [], int $delay = 0, ?RetryPolicy $policy = null): string;
}
