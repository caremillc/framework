<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;
use Careminate\Session\SessionOptions;

final readonly class SessionCookieCheck implements DeploymentCheckInterface
{
    public function __construct(private SessionOptions $options)
    {
    }

    public function check(): bool
    {
        return $this->options->secure;
    }
}
