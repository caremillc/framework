<?php

declare(strict_types=1);

namespace Careminate\Validation\Exception;

use Careminate\Validation\ErrorBag;
use RuntimeException;

final class ValidationException extends RuntimeException
{
    public function __construct(public readonly ErrorBag $errors)
    {
        parent::__construct('The supplied data is invalid.', 422);
    }
}
