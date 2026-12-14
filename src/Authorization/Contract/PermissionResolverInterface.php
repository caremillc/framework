<?php

declare(strict_types=1);

namespace Careminate\Authorization\Contract;

use Careminate\Authentication\Contract\AuthenticatableInterface;

interface PermissionResolverInterface
{
    public function allows(AuthenticatableInterface $identity, string $ability): bool;
}
