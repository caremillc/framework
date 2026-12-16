<?php

declare(strict_types=1);

namespace Careminate\Encryption\Contract;

use Careminate\Encryption\EncryptionKey;

interface KeyProviderInterface
{
    public function active(): EncryptionKey;
    public function find(string $id): ?EncryptionKey;
}
