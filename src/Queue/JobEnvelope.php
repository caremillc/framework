<?php

declare(strict_types=1);

namespace Careminate\Queue;

final readonly class JobEnvelope
{
    public function __construct(
        public string $id,
        public string $name,
        #[\SensitiveParameter] public string $json,
        public int $attempts,
        public RetryPolicy $policy,
        #[\SensitiveParameter] public string $token = '',
    ) {
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return JobPayload::decode($this->json);
    }
}
