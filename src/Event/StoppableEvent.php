<?php

declare(strict_types=1);

namespace Careminate\Event;

use Psr\EventDispatcher\StoppableEventInterface;

abstract class StoppableEvent implements StoppableEventInterface
{
    private bool $stopped = false;

    final public function stopPropagation(): void
    {
        $this->stopped = true;
    }

    final public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
