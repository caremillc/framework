<?php

declare(strict_types=1);

namespace Careminate\Authorization\Contract;

use Careminate\Authentication\Contract\AuthenticatableInterface;

interface PolicyInterface
{
    public function allows(AuthenticatableInterface $identity, string $ability, object $resource): bool;
}
