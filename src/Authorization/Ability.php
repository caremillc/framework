<?php

declare(strict_types=1);

namespace Careminate\Authorization;

final class Ability
{
    public static function validate(string $ability): void
    {
        if (strlen($ability) > 128 || preg_match('/\A[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)*\z/D', $ability) !== 1) {
            throw new \InvalidArgumentException('Invalid authorization ability.');
        }
    }
}
