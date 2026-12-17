<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Event;

use Careminate\Event\StoppableEvent;

final class ExampleEvent extends StoppableEvent
{
    /** @var list<string> */
    public array $trace = [];
}
