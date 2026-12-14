<?php

declare(strict_types=1);

namespace Careminate\Authentication\Exception;

final class AuthenticationException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Authentication required.', 401);
    }
}
