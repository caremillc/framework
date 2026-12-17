<?php

declare(strict_types=1);

namespace Careminate\Event;

use Careminate\Event\Contract\ListenerRegistryInterface;
use Careminate\Event\Exception\EventException;
use Closure;
use Psr\EventDispatcher\ListenerProviderInterface;

final readonly class ListenerProvider implements ListenerProviderInterface
{
    /** @param Closure(class-string): object $resolve */
    public function __construct(private ListenerRegistryInterface $registry, private Closure $resolve)
    {
    }

    /** @return iterable<callable(object): mixed> */
    public function getListenersForEvent(object $event): iterable
    {
        $listeners = [];
        foreach ($this->registry->matching($event) as $definition) {
            $listener = $definition->listener;
            if ($listener instanceof Closure) {
                $listeners[] = $listener;
                continue;
            }
            // Resolve only when invoked, not when selecting listeners.
            $listeners[] = function (object $event) use ($listener): mixed {
                $instance = ($this->resolve)($listener);
                if (!$instance instanceof $listener || !is_callable($instance)) {
                    throw new EventException('Invalid resolved listener.');
                }

                return $instance($event);
            };
        }

        return $listeners;
    }
}
