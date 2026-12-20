<?php

declare(strict_types=1);

namespace Careminate\Health;

use Careminate\Health\Contract\HealthCheckInterface;
use Careminate\Health\Contract\HealthManagerInterface;
use Careminate\Health\Exception\HealthException;

final class HealthManager implements HealthManagerInterface
{
    /** @var array<string, array{factory: \Closure(): HealthCheckInterface, critical: bool}> */
    private array $checks = [];
    /** @param \Closure(): HealthCheckInterface $factory */
    public function register(string $name, \Closure $factory, bool $critical = true): void
    {
        if (preg_match('/\A[a-z][a-z0-9_.-]{0,63}\z/', $name) !== 1 || isset($this->checks[$name])) {
            throw new HealthException('Invalid or duplicate health check.');
        }
        $this->checks[$name] = ['factory' => $factory, 'critical' => $critical];
    }
    public function report(): HealthReport
    {
        $results = [];
        foreach ($this->checks as $name => $definition) {
            $start = hrtime(true);
            try {
                $passed = ($definition['factory'])()->check();
            } catch (\Throwable) {
                $passed = false;
            }
            $status = $passed ? HealthStatus::Healthy : ($definition['critical'] ? HealthStatus::Unhealthy : HealthStatus::Degraded);
            $results[] = new HealthResult($name, $status, (hrtime(true) - $start) / 1000000);
        }
        return new HealthReport($results);
    }
}
