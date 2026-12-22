<?php

declare(strict_types=1);

namespace Careminate\Deployment;

use Careminate\Deployment\Exception\DeploymentException;

final readonly class MaintenanceMode
{
    private string $marker;
    public function __construct(string $directory)
    {
        $root = realpath($directory);
        if ($root === false || !is_dir($root) || is_link($directory)) {
            throw new DeploymentException('Maintenance storage unavailable.');
        }
        $this->marker = $root . DIRECTORY_SEPARATOR . 'maintenance.flag';
    }
    /**
     * Read the current marker state; a concurrent process can change it.
     *
     * @phpstan-impure
     */
    public function active(): bool
    {
        clearstatcache(true, $this->marker);
        if (is_link($this->marker)) {
            throw new DeploymentException('Invalid maintenance marker.');
        }
        if (file_exists($this->marker) && !is_file($this->marker)) {
            throw new DeploymentException('Invalid maintenance marker.');
        }
        return is_file($this->marker);
    }
    public function enable(): void
    {
        if ($this->active()) {
            return;
        }
        $handle = @fopen($this->marker, 'x');
        if ($handle === false) {
            if ($this->active()) {
                return;
            }
            throw new DeploymentException('Cannot enable maintenance.');
        }
        fclose($handle);
    }
    public function disable(): void
    {
        if ($this->active() && !@unlink($this->marker) && $this->active()) {
            throw new DeploymentException('Cannot disable maintenance.');
        }
    }
}
