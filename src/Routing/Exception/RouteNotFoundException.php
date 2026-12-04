<?php

declare(strict_types=1);

namespace Careminate\Routing\Exception;

use RuntimeException;

final class RouteNotFoundException extends RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct(
            sprintf('No route matches path "%s".', $path),
            404
        );
    }
}
