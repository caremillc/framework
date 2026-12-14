<?php

declare(strict_types=1);

namespace Careminate\Cache;

final readonly class CacheItem
{
    public function __construct(public string $payload, public ?int $expiresAt)
    {
    }

    public function expired(int $now): bool
    {
        return $this->expiresAt !== null && $this->expiresAt <= $now;
    }
}
