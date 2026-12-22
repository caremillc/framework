<?php

declare(strict_types=1);

namespace Careminate\Deployment;

use Careminate\Deployment\Contract\DeploymentCheckInterface;
use Careminate\Deployment\Contract\DeploymentManagerInterface;
use Careminate\Deployment\Exception\DeploymentException;

final class DeploymentManager implements DeploymentManagerInterface
{
    /** @var array<string, \Closure(): DeploymentCheckInterface> */
    private array $checks = [];
    /** @param \Closure(): DeploymentCheckInterface $factory */
    public function register(string $name, \Closure $factory): void
    {
        if (preg_match('/\A[a-z][a-z0-9._-]{0,63}\z/', $name) !== 1 || isset($this->checks[$name])) {
            throw new DeploymentException('Invalid or duplicate check.');
        }
        $this->checks[$name] = $factory;
    }
    public function report(): DeploymentReport
    {
        $results = [];
        foreach ($this->checks as $name => $factory) {
            try {
                $passed = $factory()->check();
            } catch (\Throwable) {
                $passed = false;
            }
            $results[] = new DeploymentResult($name, $passed);
        }
        return new DeploymentReport($results);
    }
}
