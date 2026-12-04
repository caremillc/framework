<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;
use RuntimeException;

final class FailingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        throw new RuntimeException(
            'Provider registration failed.'
        );
    }
}
