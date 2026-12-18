<?php

declare(strict_types=1);

namespace Careminate\Queue\Contract;

use Careminate\Queue\JobEnvelope;

interface QueueStoreInterface
{
    public function push(JobEnvelope $job, int $available): void;
    public function reserve(int $now): ?JobEnvelope;
    public function complete(JobEnvelope $job): void;
    public function release(JobEnvelope $job, int $now): void;
    /** @return list<array<string, mixed>> */
    public function failed(): array;
    public function retry(string $id, int $now): bool;
}
