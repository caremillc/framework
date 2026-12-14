<?php

declare(strict_types=1);

namespace Careminate\Authentication\Contract;

interface AuthenticatableInterface
{
    public function identifier(): int|string;
}
