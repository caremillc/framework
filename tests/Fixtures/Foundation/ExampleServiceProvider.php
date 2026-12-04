<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Container\Container;
use Careminate\Foundation\Application;
use Careminate\Foundation\ServiceProvider;
use stdClass;

final class ExampleServiceProvider extends ServiceProvider
{
    private bool $booted = false;

    public function register(): void
    {
        $this->container()->singleton(
            'example.service',
            static fn (): stdClass => new stdClass()
        );
    }

    public function boot(): void
    {
        $this->booted = true;
    }

    public function getApplication(): Application
    {
        return $this->application();
    }

    public function getContainer(): Container
    {
        return $this->container();
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }
}
