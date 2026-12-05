<?php

declare(strict_types=1);

namespace Careminate\Exception;

use Careminate\Exception\Contract\ExceptionReporterInterface;
use Throwable;

final class ExceptionReporter implements ExceptionReporterInterface
{
    public function report(Throwable $exception): void
    {
        error_log(
            sprintf(
                'Careminate exception: %s',
                $exception::class
            )
        );
    }
}
