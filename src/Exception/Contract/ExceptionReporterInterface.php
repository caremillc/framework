<?php

declare(strict_types=1);

namespace Careminate\Exception\Contract;

use Throwable;

interface ExceptionReporterInterface
{
    public function report(Throwable $exception): void;
}
