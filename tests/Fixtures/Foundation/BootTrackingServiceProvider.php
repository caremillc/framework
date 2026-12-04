<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Foundation;

use Careminate\Foundation\ServiceProvider;

final class BootTrackingServiceProvider extends ServiceProvider
{
    private int $bootCount = 0;

    private bool $previousProviderBooted = false;

    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->bootCount++;

        foreach ($this->application()->providers() as $provider) {
            if ($provider instanceof ExampleServiceProvider) {
                $this->previousProviderBooted = $provider->isBooted();

                break;
            }
        }
    }

    public function bootCount(): int
    {
        return $this->bootCount;
    }

    public function previousProviderBooted(): bool
    {
        return $this->previousProviderBooted;
    }
}
