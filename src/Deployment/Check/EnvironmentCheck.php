<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class EnvironmentCheck implements DeploymentCheckInterface
{
    public function __construct(private RepositoryInterface $config)
    {
    }
    public function check(): bool
    {
        return $this->config->get('app.environment') === 'production'
            && $this->config->get('app.debug') === false;
    }
}
