<?php

declare(strict_types=1);

namespace Careminate\Authorization;

final readonly class AccessDecision
{
    private function __construct(private bool $granted)
    {
    }
    public static function allow(): self
    {
        return new self(true);
    }
    public static function deny(): self
    {
        return new self(false);
    }
    public function allowed(): bool
    {
        return $this->granted;
    }
}
