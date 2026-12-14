<?php

declare(strict_types=1);

namespace Careminate\Authentication\Contract;

interface PasswordHasherInterface
{
    public function hash(#[\SensitiveParameter] string $password): string;
    public function verify(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $hash): bool;
    public function needsRehash(#[\SensitiveParameter] string $hash): bool;
}
