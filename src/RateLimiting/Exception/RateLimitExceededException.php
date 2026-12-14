<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Exception;

use Careminate\RateLimiting\RateLimitResult;

final class RateLimitExceededException extends \RuntimeException
{
    public function __construct(public readonly RateLimitResult $result)
    {
        parent::__construct('Too many requests.');
    }
}
