<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\Driver\DatabaseDriver;
use Careminate\Queue\Driver\SyncDriver;

final readonly class QueueManager
{
    public function __construct(private SyncDriver $sync, private DatabaseDriver $database)
    {
    }
    public function driver(string $name = 'database'): QueueInterface
    {
        return match ($name) {
            'sync' => $this->sync, 'database' => $this->database, default => throw new \InvalidArgumentException('Unknown queue driver.')
        };
    }
}
