<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\AuthenticatableInterface;

final readonly class Identity implements AuthenticatableInterface
{
    public function __construct(private int|string $id)
    {
    }
    public function identifier(): int|string
    {
        return $this->id;
    }
}
