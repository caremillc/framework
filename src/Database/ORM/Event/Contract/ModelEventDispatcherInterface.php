<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event\Contract;

use Careminate\Database\ORM\Event\ModelEvent;
use Closure;

interface ModelEventDispatcherInterface
{
    public function dispatch(ModelEvent $event): void;

    public function isSuppressed(): bool;

    /**
     * @template T
     *
     * @param Closure(): T $callback
     *
     * @return T
     */
    public function withoutEvents(
        Closure $callback
    ): mixed;
}
