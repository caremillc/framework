<?php

declare(strict_types=1);

namespace Careminate\Authorization\Exception;

final class AuthorizationException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Access denied.', 403);
    }
}
