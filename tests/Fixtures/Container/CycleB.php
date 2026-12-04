<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Container;

final class CycleB
{
    public function __construct(
        public readonly CycleA $dependency
    ) {
    }
}
