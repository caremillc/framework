<?php

declare(strict_types=1);

namespace Careminate\Deployment;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Exception\DeploymentException;

/** A lightweight bootstrap gate; deployment probes run separately via deploy:check. */
final readonly class ProductionGuard
{
    public function __construct(private RepositoryInterface $config)
    {
    }

    public function enforce(): void
    {
        $environment = $this->config->get('app.environment');
        $debug = $this->config->get('app.debug');
        if (!is_string($environment) || !in_array($environment, ['local', 'development', 'testing', 'staging', 'production'], true)
            || !is_bool($debug)
            || (in_array($environment, ['staging', 'production'], true) && $debug)) {
            throw new DeploymentException('Unsafe application environment configuration.');
        }
    }
}
