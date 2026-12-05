<?php

declare(strict_types=1);

namespace Careminate\Log\Formatter;

use Careminate\Log\LogRecord;

interface FormatterInterface
{
    public function format(LogRecord $record): string;
}
