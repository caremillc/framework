<?php

declare(strict_types=1);

namespace Careminate\Encryption\Contract;

interface EncrypterInterface
{
    public function encrypt(#[\SensitiveParameter] string $plaintext, string $context): string;
    public function decrypt(#[\SensitiveParameter] string $payload, string $context): string;
}
