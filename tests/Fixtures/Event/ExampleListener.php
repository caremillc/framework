<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Event;

final class ExampleListener
{
    public function __invoke(ExampleEvent $event): void
    {
        $event->trace[] = 'class';
    }
}
