<?php

declare(strict_types=1);

namespace Careminate\Log\Handler;

use Careminate\Log\Exception\LoggingException;
use Careminate\Log\Formatter\FormatterInterface;
use Careminate\Log\Level;
use Careminate\Log\LogRecord;
use InvalidArgumentException;

final class StreamHandler implements HandlerInterface
{
    public function __construct(
        private readonly string $path,
        private readonly FormatterInterface $formatter,
        private readonly Level $minimum = Level::Debug
    ) {
        if (
            trim($path) === ''
            || str_contains($path, "\0")
            || str_contains($path, '://')
        ) {
            throw new InvalidArgumentException(
                'Invalid log file path.'
            );
        }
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

        $content = $this->formatter->format($record)
            . PHP_EOL;

        $stream = @fopen($this->path, 'ab');

        if ($stream === false) {
            throw new LoggingException(
                'Unable to open log file.'
            );
        }

        try {
            if (!flock($stream, LOCK_EX)) {
                throw new LoggingException(
                    'Unable to acquire log file lock.'
                );
            }

            $length = strlen($content);
            $offset = 0;

            while ($offset < $length) {
                $written = fwrite(
                    $stream,
                    substr($content, $offset)
                );

                if ($written === false || $written === 0) {
                    throw new LoggingException(
                        'Unable to write complete log record.'
                    );
                }

                $offset += $written;
            }

            if (!fflush($stream)) {
                throw new LoggingException(
                    'Unable to flush log file.'
                );
            }
        } finally {
            fclose($stream);
        }
    }
}
