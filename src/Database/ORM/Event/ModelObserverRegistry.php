<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event;

use Careminate\Container\Container;
use Careminate\Database\ORM\Event\Contract\ModelObserverInterface;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Model;
use Throwable;

final class ModelObserverRegistry
{
    /**
     * @var array<
     *     class-string<Model>,
     *     list<ModelObserverInterface|class-string<ModelObserverInterface>>
     * >
     */
    private array $observers = [];

    public function __construct(
        private readonly ?Container $container = null
    ) {
    }

    /**
     * @param class-string<Model> $model
     * @param ModelObserverInterface|class-string<ModelObserverInterface> $observer
     */
    public function observe(
        string $model,
        ModelObserverInterface|string $observer
    ): void {
        $registered = $this->observers[$model] ?? [];

        if (in_array($observer, $registered, true)) {
            return;
        }

        $this->observers[$model][] = $observer;
    }

    /**
     * @return list<ModelObserverInterface>
     */
    public function resolve(Model $model): array
    {
        $resolved = [];

        foreach (
            $this->observers[$model::class] ?? [] as $observer
        ) {
            if ($observer instanceof ModelObserverInterface) {
                $resolved[] = $observer;

                continue;
            }

            if ($this->container === null) {
                throw new ModelEventException(
                    'Observer class resolution requires a container.'
                );
            }

            try {
                $resolved[] = $this->container->make(
                    $observer
                );
            } catch (Throwable $exception) {
                throw new ModelEventException(
                    'Unable to resolve model observer.',
                    0,
                    $exception
                );
            }
        }

        return $resolved;
    }

    /**
     * @param class-string<Model> $model
     */
    public function forget(string $model): void
    {
        unset($this->observers[$model]);
    }

    public function clear(): void
    {
        $this->observers = [];
    }

}
