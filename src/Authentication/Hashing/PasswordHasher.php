<?php

declare(strict_types=1);

namespace Careminate\Authentication\Hashing;

use Careminate\Authentication\Contract\PasswordHasherInterface;
use InvalidArgumentException;
use RuntimeException;

final class PasswordHasher implements PasswordHasherInterface
{
    public function __construct()
    {
        if (!in_array('argon2id', password_algos(), true)) {
            throw new RuntimeException('Argon2id password hashing is unavailable.');
        }
    }

    public function hash(#[\SensitiveParameter] string $password): string
    {
        if (!$this->acceptable($password)) {
            throw new InvalidArgumentException('Invalid password length or encoding.');
        }

        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public function verify(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $hash): bool
    {
        if (!$this->acceptable($password)) {
            return false;
        }

        // Legacy bcrypt hashes cannot distinguish bytes beyond byte 72.
        if (password_get_info($hash)['algoName'] === 'bcrypt' && strlen($password) > 72) {
            return false;
        }

        return password_verify($password, $hash);
    }

    public function needsRehash(#[\SensitiveParameter] string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID);
    }

    private function acceptable(#[\SensitiveParameter] string $password): bool
    {
        return $password !== '' && strlen($password) <= 1024 && !str_contains($password, "\0");
    }
}
