<?php

declare(strict_types=1);

namespace Careminate\Health;

final readonly class HealthReport
{
    /** @param list<HealthResult> $checks */
    public function __construct(public array $checks)
    {
    }
    public function status(): HealthStatus
    {
        if ($this->checks === []) {
            return HealthStatus::Unhealthy;
        }
        $status = HealthStatus::Healthy;
        foreach ($this->checks as $check) {
            if ($check->status === HealthStatus::Unhealthy) {
                return HealthStatus::Unhealthy;
            }
            if ($check->status === HealthStatus::Degraded) {
                $status = HealthStatus::Degraded;
            }
        }
        return $status;
    }
}
