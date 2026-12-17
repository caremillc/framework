<?php

declare(strict_types=1);

namespace Careminate\Event\Contract;

use Careminate\Event\ListenerDefinition;
use Closure;

interface ListenerRegistryInterface
{
    /** @param class-string $event
     * @param Closure|class-string $listener
     */
    public function listen(string $event, Closure|string $listener, int $priority = 0): void;

    public function subscribe(EventSubscriberInterface $subscriber): void;

    /** @return list<ListenerDefinition> */
    public function matching(object $event): array;
}
