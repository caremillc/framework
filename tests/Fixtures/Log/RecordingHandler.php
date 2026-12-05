<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Log;

use Careminate\Log\Handler\HandlerInterface;
use Careminate\Log\Level;
use Careminate\Log\LogRecord;

final class RecordingHandler implements HandlerInterface
{
    /**
     * @var list<LogRecord>
     */
    public array $records = [];

    public function __construct(
        private readonly Level $minimum = Level::Debug
    ) {
    }

    public function accepts(Level $level): bool
    {
        return $level->meets($this->minimum);
    }

    public function handle(LogRecord $record): void
    {
        if ($this->accepts($record->level)) {
            $this->records[] = $record;
        }
    }
}
