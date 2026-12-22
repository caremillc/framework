<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class StorageCheck implements DeploymentCheckInterface
{
    /** @param list<string> $directories */
    public function __construct(private array $directories)
    {
    }
    public function check(): bool
    {
        if ($this->directories === []) {
            return false;
        }
        foreach ($this->directories as $directory) {
            if (!is_dir($directory) || !is_readable($directory) || !is_writable($directory)) {
                return false;
            }
        }
        return true;
    }
}
