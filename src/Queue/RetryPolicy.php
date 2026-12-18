<?php

declare(strict_types=1);

namespace Careminate\Queue;

final readonly class RetryPolicy
{
    public function __construct(public int $attempts = 3, public int $backoff = 30, public int $lease = 300)
    {
        if ($attempts < 1 || $attempts > 100 || $backoff < 0 || $backoff > 86400 || $lease < 1 || $lease > 86400) {
            throw new \InvalidArgumentException('Invalid retry policy.');
        }
    }
}
