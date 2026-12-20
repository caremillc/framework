<?php

declare(strict_types=1);

namespace Careminate\Health\Check;

use Careminate\Health\Contract\HealthCheckInterface;

final readonly class EnvironmentCheck implements HealthCheckInterface
{
    /** @param list<string> $extensions */
    public function __construct(private array $extensions)
    {
    }
    public function check(): bool
    {
        foreach ($this->extensions as $extension) {
            if (!extension_loaded($extension)) {
                return false;
            }
        }
        return true;
    }
}
