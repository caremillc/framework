<?php

declare(strict_types=1);

namespace Careminate\Authentication\Contract;

interface GuardInterface
{
    public function authenticate(string $login, #[\SensitiveParameter] string $password): ?AuthenticatableInterface;
}
