<?php

declare(strict_types=1);

namespace Careminate\Foundation;

use Careminate\Container\Container;
use Careminate\Foundation\Contract\ServiceProviderInterface;

abstract class ServiceProvider implements ServiceProviderInterface
{
    public function __construct(
        private readonly Application $application
    ) {
    }

    /**
     * Get the application that owns this service provider.
     */
    final protected function application(): Application
    {
        return $this->application;
    }

    /**
     * Get the application's dependency injection container.
     */
    final protected function container(): Container
    {
        return $this->application->container();
    }

    /**
     * Register services with the application container.
     */
    abstract public function register(): void;

    /**
     * Boot the registered services.
     */
    public function boot(): void
    {
    }
}
