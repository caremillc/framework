<?php

declare(strict_types=1);

namespace Careminate\Security\Csrf\Exception;

final class CsrfTokenMismatchException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid CSRF token.', 403);
    }
}
