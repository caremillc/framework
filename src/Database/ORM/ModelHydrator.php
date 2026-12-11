<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Database\ORM\Event\ModelObserverRegistry;

final class ModelHydrator
{
    private readonly ModelEventDispatcher $events;

    public function __construct(
        ?ModelEventDispatcher $events = null
    ) {
        $this->events = $events
            ?? new ModelEventDispatcher(
                new ModelObserverRegistry()
            );
    }

    public function events(): ModelEventDispatcher
    {
        return $this->events;
    }

    /**
     * @template T of Model
     *
     * @param class-string<T> $model
     * @param array<string, mixed> $attributes
     *
     * @return T
     */
    public function hydrate(
        string $model,
        array $attributes,
        ConnectionInterface $connection,
        bool $dispatchRetrieved = true
    ): Model {
        $instance = new $model();

        $instance->synchronizePersistence(
            $attributes,
            $connection
        );

        if ($dispatchRetrieved) {
            $this->events->dispatch(
                ModelEvent::capture(
                    ModelEventType::Retrieved,
                    $instance,
                    $connection
                )
            );
        }

        return $instance;
    }

    /**
     * @template T of Model
     *
     * @param class-string<T> $model
     * @param list<array<string, mixed>> $rows
     *
     * @return list<T>
     */
    public function hydrateMany(
        string $model,
        array $rows,
        ConnectionInterface $connection
    ): array {
        $models = [];

        foreach ($rows as $row) {
            $models[] = $this->hydrate(
                $model,
                $row,
                $connection
            );
        }

        return $models;
    }
}
