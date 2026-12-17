<?php

declare(strict_types=1);

namespace Careminate\Event\Contract;

interface EventDispatcherInterface extends \Psr\EventDispatcher\EventDispatcherInterface
{
    /** @template T of object
     * @param T $event
     * @return T
     */
    public function dispatch(object $event): object;
}
