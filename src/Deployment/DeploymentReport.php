<?php

declare(strict_types=1);

namespace Careminate\Deployment;

final readonly class DeploymentReport
{
    /** @param list<DeploymentResult> $results */
    public function __construct(public array $results)
    {
    }
    public function passed(): bool
    {
        if ($this->results === []) {
            return false;
        }
        foreach ($this->results as $result) {
            if (!$result->passed) {
                return false;
            }
        }
        return true;
    }
}
