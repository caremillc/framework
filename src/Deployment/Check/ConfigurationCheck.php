<?php

declare(strict_types=1);

namespace Careminate\Deployment\Check;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Contract\DeploymentCheckInterface;
use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\KeyRing;

final readonly class ConfigurationCheck implements DeploymentCheckInterface
{
    public function __construct(private RepositoryInterface $config)
    {
    }

    public function check(): bool
    {
        try {
            $id = $this->config->get('encryption.active_id');
            $encoded = $this->config->get('encryption.key');
            $previous = $this->config->get('encryption.previous', []);
            if (!is_string($id) || !is_string($encoded) || !is_array($previous) || count($previous) > 16) {
                return false;
            }
            $keys = [];
            foreach ($previous as $oldId => $oldKey) {
                if (!is_string($oldKey)) {
                    return false;
                }
                $keys[] = EncryptionKey::fromBase64((string) $oldId, $oldKey);
            }
            new KeyRing(EncryptionKey::fromBase64($id, $encoded), ...$keys);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
