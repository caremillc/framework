<?php

declare(strict_types=1);

namespace Careminate\Health\Check;

use Careminate\Health\Contract\HealthCheckInterface;

final readonly class FilesystemCheck implements HealthCheckInterface
{
    public function __construct(private string $directory)
    {
    }
    public function check(): bool
    {
        return is_dir($this->directory) && is_readable($this->directory) && is_writable($this->directory);
    }
}
