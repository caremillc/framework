<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Contract\DeploymentCheckInterface;

final readonly class HttpsConfigurationCheck implements DeploymentCheckInterface
{
    public function __construct(private RepositoryInterface $config)
    {
    }

    public function check(): bool
    {
        $url = $this->config->get('deployment.public_url');

        return is_string($url) && self::accepts($url);
    }

    public static function accepts(string $url): bool
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f]/', $url) !== 0
            || str_contains($url, '\\') || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && isset($parts['host'])
            && $parts['host'] !== ''
            && !array_key_exists('user', $parts)
            && !array_key_exists('pass', $parts)
            && !array_key_exists('query', $parts)
            && !array_key_exists('fragment', $parts)
            && (!isset($parts['port']) || $parts['port'] >= 1);
    }
}
