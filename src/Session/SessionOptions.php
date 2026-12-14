<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Session\Exception\SessionException;

final readonly class SessionOptions
{
    public function __construct(public string $name = 'CAREMISESSID', public bool $secure = true, public int $idleSeconds = 1800, public int $absoluteSeconds = 28800)
    {
        if (preg_match('/\A[A-Za-z][A-Za-z0-9]*\z/D', $name) !== 1 || $idleSeconds < 1 || $absoluteSeconds < $idleSeconds) {
            throw new SessionException('Invalid session options.');
        }
    }
}
