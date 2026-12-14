<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\GuardInterface;
use InvalidArgumentException;

final class AuthenticationManager
{
    /** @var array<string, GuardInterface> */
    private array $guards = [];
    public function register(string $name, GuardInterface $guard): void
    {
        if ($name === '' || isset($this->guards[$name])) {
            throw new InvalidArgumentException('Invalid or duplicate authentication guard.');
        }
        $this->guards[$name] = $guard;
    }
    public function guard(string $name = 'default'): GuardInterface
    {
        return $this->guards[$name] ?? throw new InvalidArgumentException('Unknown authentication guard.');
    }
}
