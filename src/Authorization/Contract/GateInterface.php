<?php

declare(strict_types=1);

namespace Careminate\Authorization\Contract;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\AccessDecision;

interface GateInterface
{
    public function inspect(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): AccessDecision;
    public function allows(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): bool;
    public function denies(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): bool;
    public function authorize(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): void;
}
