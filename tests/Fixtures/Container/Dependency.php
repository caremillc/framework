<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Container;

final class Dependency implements DependencyContract
{
    public function name(): string
    {
        return 'Careminate';
    }
}
