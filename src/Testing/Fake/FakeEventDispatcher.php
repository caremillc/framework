<?php

declare(strict_types=1);

namespace Careminate\Testing\Fake;

use Careminate\Event\Contract\EventDispatcherInterface;

final class FakeEventDispatcher implements EventDispatcherInterface
{
    /** @var list<object> */
    private array $events = [];
    /** @template T of object
     * @param T $event
     * @return T
     */
    public function dispatch(object $event): object
    {
        $this->events[] = $event;
        return $event;
    }
    /** @return list<object> */
    public function events(): array
    {
        return $this->events;
    }
    public function clear(): void
    {
        $this->events = [];
    }
}
