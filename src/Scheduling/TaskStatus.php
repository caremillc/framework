<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

enum TaskStatus: string
{
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
