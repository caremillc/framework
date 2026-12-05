<?php

declare(strict_types=1);

namespace Careminate\Exception;

use Careminate\Exception\Contract\ExceptionReporterInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class ExceptionReporter implements ExceptionReporterInterface
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    public function report(Throwable $exception): void
    {
        $this->logger->error(
            'Unhandled application exception.',
            [
                'exception' => $exception,
            ]
        );
    }
}
