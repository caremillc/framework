<?php

declare(strict_types=1);

namespace Careminate\Event;

use Closure;

final readonly class ListenerDefinition
{
    /** @param class-string $event
     * @param Closure|class-string $listener
     */
    public function __construct(
        public string $event,
        public Closure|string $listener,
        public int $priority = 0,
    ) {
    }
}
