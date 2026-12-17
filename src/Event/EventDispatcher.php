<?php

declare(strict_types=1);

namespace Careminate\Event;

use Careminate\Event\Contract\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;
use UnexpectedValueException;

final readonly class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(
        private ListenerProviderInterface $listeners
    ) {
    }

    /**
     * @template T of object
     *
     * @param T $event
     *
     * @return T
     */
    public function dispatch(object $event): object
    {
        if (
            $event instanceof StoppableEventInterface
            && $event->isPropagationStopped()
        ) {
            return $event;
        }

        foreach ($this->listeners->getListenersForEvent($event) as $listener) {
            if (
                $event instanceof StoppableEventInterface
                && $event->isPropagationStopped()
            ) {
                break;
            }

            if (!is_callable($listener)) {
                throw new UnexpectedValueException(
                    'Event listener must be callable.'
                );
            }

            $listener($event);

            if (
                $event instanceof StoppableEventInterface
                && $event->isPropagationStopped()
            ) {
                break;
            }
        }

        return $event;
    }
}
