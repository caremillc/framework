<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Container;

final class Service
{
    public function __construct(
        public readonly Dependency $dependency,
        public readonly DependencyContract $contract
    ) {
    }
}
