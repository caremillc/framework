<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Contract\GuardInterface;
use Careminate\Authentication\Contract\PasswordHasherInterface;
use Careminate\Authentication\Contract\UserProviderInterface;

final class CredentialGuard implements GuardInterface
{
    private readonly string $dummyHash;

    public function __construct(
        private readonly UserProviderInterface $users,
        private readonly PasswordHasherInterface $hasher,
    ) {
        $this->dummyHash = $hasher->hash(bin2hex(random_bytes(32)));
    }

    public function authenticate(string $login, #[\SensitiveParameter] string $password): ?AuthenticatableInterface
    {
        if ($login === '' || strlen($login) > 254 || str_contains($login, "\0")
            || $password === '' || strlen($password) > 1024 || str_contains($password, "\0")) {
            return null;
        }

        $record = $this->users->retrieveByLogin($login);
        $valid = $this->hasher->verify($password, $record?->passwordHash() ?? $this->dummyHash);

        return $valid ? $record?->identity : null;
    }
}
