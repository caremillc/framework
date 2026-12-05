<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Exception;

use Careminate\Exception\Contract\ExceptionReporterInterface;
use Throwable;

final class RecordingExceptionReporter implements ExceptionReporterInterface
{
    /**
     * @var list<Throwable>
     */
    private array $exceptions = [];

    public function report(Throwable $exception): void
    {
        $this->exceptions[] = $exception;
    }

    /**
     * @return list<Throwable>
     */
    public function exceptions(): array
    {
        return $this->exceptions;
    }

    public function count(): int
    {
        return count($this->exceptions);
    }
}
