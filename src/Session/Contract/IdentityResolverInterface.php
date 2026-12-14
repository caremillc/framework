<?php

declare(strict_types=1);

namespace Careminate\Session\Contract;

use Careminate\Authentication\Contract\AuthenticatableInterface;

interface IdentityResolverInterface
{
    public function resolve(int|string $id): ?AuthenticatableInterface;
}
