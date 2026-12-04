<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;
use RuntimeException;

final class FailingBootServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        throw new RuntimeException(
            'Service provider boot failed.'
        );
    }
}
