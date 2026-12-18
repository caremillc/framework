<?php

declare(strict_types=1);

namespace Careminate\Queue\Contract;

interface JobInterface
{
    /** @param array<string, mixed> $payload */
    public function handle(array $payload): void;
}
