<?php

declare(strict_types=1);

namespace Careminate\Health;

final readonly class HealthResult
{
    public function __construct(public string $name, public HealthStatus $status, public float $milliseconds)
    {
    }
}
