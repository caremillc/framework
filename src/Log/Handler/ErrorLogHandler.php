<?php

declare(strict_types=1);

namespace Careminate\Log\Handler;

use Careminate\Log\Exception\LoggingException;
use Careminate\Log\Formatter\FormatterInterface;
use Careminate\Log\Level;
use Careminate\Log\LogRecord;

final class ErrorLogHandler implements HandlerInterface
{
    public function __construct(
        private readonly FormatterInterface $formatter,
        private readonly Level $minimum = Level::Debug
    ) {
    }

    public function accepts(Level $level): bool
    {
        return $level->meets($this->minimum);
    }

    public function handle(LogRecord $record): void
    {
        if (!$this->accepts($record->level)) {
            return;
        }

        if (!error_log($this->formatter->format($record))) {
            throw new LoggingException(
                'Failed to write PHP error log.'
            );
        }
    }
}
