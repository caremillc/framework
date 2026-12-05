<?php

declare(strict_types=1);

namespace Careminate\Log\Formatter;

use Careminate\Log\LogRecord;

final class JsonFormatter implements FormatterInterface
{
    public function format(LogRecord $record): string
    {
        return json_encode(
            [
                'timestamp' => $record->timestamp
                    ->format('Y-m-d\TH:i:s.uP'),
                'channel' => $record->channel,
                'level' => $record->level->value,
                'message' => $record->message,
                'context' => $record->context,
            ],
            JSON_THROW_ON_ERROR
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE
        );
    }
}
