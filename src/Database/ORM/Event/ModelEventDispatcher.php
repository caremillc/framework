<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event;

use Careminate\Database\ORM\Event\Contract\ModelEventDispatcherInterface;
use Careminate\Database\ORM\Event\Contract\ModelObserverInterface;
use Careminate\Database\ORM\Event\Exception\ModelEventCancelledException;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Model;
use Closure;

final class ModelEventDispatcher implements ModelEventDispatcherInterface
{
    private int $suppressionDepth = 0;

    /**
     * @var array<int, true>
     */
    private array $activeModels = [];

    public function __construct(
        private readonly ModelObserverRegistry $registry
    ) {
    }

    public function dispatch(
        ModelEvent $event
    ): void {
        if ($this->isSuppressed()) {
            return;
        }

        $this->assertNotCancelled($event);

        foreach (
            $this->registry->resolve($event->model) as $observer
        ) {
            $this->invoke($observer, $event);

            $this->assertNotCancelled($event);
        }
    }

    public function isSuppressed(): bool
    {
        return $this->suppressionDepth > 0;
    }

    /**
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    public function withoutEvents(
        Closure $callback
    ): mixed {
        ++$this->suppressionDepth;

        try {
            return $callback();
        } finally {
            --$this->suppressionDepth;
        }
    }

    /**
     * Prevent reentrant persistence of the same model object.
     *
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    public function guard(
        Model $model,
        Closure $callback
    ): mixed {
        $identity = spl_object_id($model);

        if (isset($this->activeModels[$identity])) {
            throw new ModelEventException(
                'Recursive model persistence is prohibited.'
            );
        }

        $this->activeModels[$identity] = true;

        try {
            return $callback();
        } finally {
            unset($this->activeModels[$identity]);
        }
    }

    private function assertNotCancelled(
        ModelEvent $event
    ): void {
        if ($event->isCancelled()) {
            throw new ModelEventCancelledException(
                $event->type
            );
        }
    }

    private function invoke(
        ModelObserverInterface $observer,
        ModelEvent $event
    ): void {
        match ($event->type) {
            ModelEventType::Saving =>
            $observer->saving($event),

            ModelEventType::Saved =>
            $observer->saved($event),

            ModelEventType::Creating =>
            $observer->creating($event),

            ModelEventType::Created =>
            $observer->created($event),

            ModelEventType::Updating =>
            $observer->updating($event),

            ModelEventType::Updated =>
            $observer->updated($event),

            ModelEventType::Deleting =>
            $observer->deleting($event),

            ModelEventType::Deleted =>
            $observer->deleted($event),

            ModelEventType::Retrieved =>
            $observer->retrieved($event),
            ModelEventType::Restoring =>
            $observer->restoring($event),

            ModelEventType::Restored =>
            $observer->restored($event),
        };
    }
}
