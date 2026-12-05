<?php

declare(strict_types=1);

namespace Careminate\Http\Exception;

use Throwable;

interface HttpExceptionInterface extends Throwable
{
    public function statusCode(): int;

    /**
     * @return array<string, string>
     */
    public function headers(): array;
}
