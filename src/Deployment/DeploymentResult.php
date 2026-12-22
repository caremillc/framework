<?php

declare(strict_types=1);

namespace Careminate\Deployment;

final readonly class DeploymentResult
{
    public function __construct(public string $name, public bool $passed)
    {
    }
}
