<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Container;

final class CycleA
{
    public function __construct(
        public readonly CycleB $dependency
    ) {
    }
}
