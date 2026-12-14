<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\AuthenticatableInterface;

final readonly class CredentialRecord
{
    public function __construct(public AuthenticatableInterface $identity, #[\SensitiveParameter] private string $hash)
    {
    }
    public function passwordHash(): string
    {
        return $this->hash;
    }
    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['identity' => $this->identity];
    }
    /** @return never */
    public function __serialize(): array
    {
        throw new \LogicException('Credential records cannot be serialized.');
    }
}
