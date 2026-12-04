<?php

declare(strict_types=1);

namespace Careminate\Foundation;

use Careminate\Container\Container;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class Application
{
    /**
     * The normalized base path of the application.
     */
    private readonly string $basePath;

    /**
     * The application's dependency injection container.
     */
    private readonly Container $container;

    public function __construct(string $basePath)
    {
        $resolved = realpath($basePath);

        if ($resolved === false || !is_dir($resolved)) {
            throw new InvalidArgumentException(
                'The application base path must be an existing directory.'
            );
        }

        $this->basePath = $resolved;

        $this->container = new Container();

        $this->registerCoreInstances();
    }

    /**
     * Get the normalized application base path.
     */
    public function basePath(): string
    {
        return $this->basePath;
    }

    /**
     * Get the application's dependency injection container.
     */
    public function container(): Container
    {
        return $this->container;
    }

    /**
     * Register the foundational application instances.
     */
    private function registerCoreInstances(): void
    {
        $this->container->instance(
            Application::class,
            $this
        );

        $this->container->instance(
            Container::class,
            $this->container
        );

        $this->container->alias(
            ContainerInterface::class,
            Container::class
        );
    }
}
