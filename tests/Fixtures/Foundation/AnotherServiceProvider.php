<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;
use stdClass;

final class AnotherServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container()->instance(
            'another.service',
            new stdClass()
        );
    }
}
