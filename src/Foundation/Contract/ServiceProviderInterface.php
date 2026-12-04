<?php

declare(strict_types=1);

namespace Careminate\Foundation\Contract;

interface ServiceProviderInterface
{
    /**
     * Register services with the application container.
     */
    public function register(): void;

    /**
     * Boot the registered services.
     */
    public function boot(): void;
}
