<?php

declare(strict_types=1);

namespace Careminate\Log\Handler;

use Careminate\Log\Level;
use Careminate\Log\LogRecord;

interface HandlerInterface
{
    public function accepts(Level $level): bool;

    public function handle(LogRecord $record): void;
}
