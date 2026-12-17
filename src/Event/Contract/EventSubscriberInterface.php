<?php

declare(strict_types=1);

namespace Careminate\Event\Contract;

use Careminate\Event\ListenerDefinition;

interface EventSubscriberInterface
{
    /** @return list<ListenerDefinition> */
    public function listeners(): array;
}
