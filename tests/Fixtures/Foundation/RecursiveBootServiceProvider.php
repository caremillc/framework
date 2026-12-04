<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;

final class RecursiveBootServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->application()->boot();
    }
}
