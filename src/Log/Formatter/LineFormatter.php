<?php

declare(strict_types=1);

namespace Careminate\Log\Formatter;

use Careminate\Log\LogRecord;

final class LineFormatter implements FormatterInterface
{
    public function format(LogRecord $record): string
    {
        $message = str_replace(
            ["\r", "\n", "\0"],
            ['\r', '\n', '\0'],
            $record->message
        );

        $context = json_encode(
            $record->context,
            JSON_THROW_ON_ERROR
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
        );

        return sprintf(
            '[%s] %s.%s: %s %s',
            $record->timestamp->format(
                'Y-m-d\TH:i:s.uP'
            ),
            $record->channel,
            strtoupper($record->level->value),
            $message,
            $context
        );
    }
}
