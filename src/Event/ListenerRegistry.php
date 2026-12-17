<?php

declare(strict_types=1);

namespace Careminate\Event;

use Careminate\Event\Contract\EventSubscriberInterface;
use Careminate\Event\Contract\ListenerRegistryInterface;
use Careminate\Event\Exception\EventException;
use Closure;
use ReflectionClass;

final class ListenerRegistry implements ListenerRegistryInterface
{
    /** @var list<ListenerDefinition> */
    private array $definitions = [];

    /** @param class-string $event
     * @param Closure|class-string $listener
     */
    public function listen(string $event, Closure|string $listener, int $priority = 0): void
    {
        $definition = new ListenerDefinition($event, $listener, $priority);
        $this->validate($definition);
        $this->definitions[] = $definition;
    }

    public function subscribe(EventSubscriberInterface $subscriber): void
    {
        $definitions = $subscriber->listeners();
        foreach ($definitions as $definition) {
            $this->validate($definition);
        }
        foreach ($definitions as $definition) {
            $this->definitions[] = $definition;
        }
    }

    public function matching(object $event): array
    {
        $matches = [];
        foreach ($this->definitions as $definition) {
            if (is_a($event, $definition->event)) {
                $matches[] = $definition;
            }
        }
        // PHP stable sorting preserves registration order for equal priorities.
        usort($matches, static fn (ListenerDefinition $a, ListenerDefinition $b): int => $b->priority <=> $a->priority);

        return $matches;
    }

    private function validate(ListenerDefinition $definition): void
    {
        if (!class_exists($definition->event) && !interface_exists($definition->event)) {
            throw new EventException('Unknown event type.');
        }
        if (is_string($definition->listener)) {
            if (!class_exists($definition->listener)) {
                throw new EventException('Unknown listener class.');
            }
            $reflection = new ReflectionClass($definition->listener);
            if (!$reflection->isInstantiable() || !$reflection->hasMethod('__invoke')) {
                throw new EventException('Listener must be an invokable concrete class.');
            }
            $method = $reflection->getMethod('__invoke');
            if (!$method->isPublic() || $method->isStatic()) {
                throw new EventException('Listener must expose a public instance invocation method.');
            }
        }
    }
}
