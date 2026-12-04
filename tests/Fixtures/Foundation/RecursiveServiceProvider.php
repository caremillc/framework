<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;

final class RecursiveServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->application()->register(self::class);
    }
}
