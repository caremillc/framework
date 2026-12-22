<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class PlatformCheck implements DeploymentCheckInterface
{
    public function check(): bool
    {
        if (PHP_VERSION_ID < 80512 || PHP_VERSION_ID >= 90000) {
            return false;
        }
        foreach (['pdo', 'intl', 'sodium', 'openssl'] as $extension) {
            if (!extension_loaded($extension)) {
                return false;
            }
        }
        return true;
    }
}
