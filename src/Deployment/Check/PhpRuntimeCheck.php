<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Deployment\Contract\DeploymentCheckInterface;

final class PhpRuntimeCheck implements DeploymentCheckInterface
{
    public function check(): bool
    {
        return self::accepts(
            ini_get('display_errors'),
            ini_get('display_startup_errors'),
            ini_get('log_errors'),
            ini_get('zend.exception_ignore_args'),
            ini_get('expose_php'),
        );
    }

    public static function accepts(
        string|false $display,
        string|false $startup,
        string|false $logging,
        string|false $ignoreArgs,
        string|false $expose,
    ): bool {
        return self::disabled($display)
            && self::disabled($startup)
            && self::enabled($logging)
            && self::enabled($ignoreArgs)
            && self::disabled($expose);
    }

    private static function enabled(string|false $value): bool
    {
        return $value !== false && in_array(strtolower($value), ['1', 'on', 'yes', 'true'], true);
    }

    private static function disabled(string|false $value): bool
    {
        return $value !== false && in_array(strtolower($value), ['', '0', 'off', 'no', 'false', 'none'], true);
    }
}
