<?php

declare(strict_types=1);

namespace Careminate\Foundation;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Config\Repository;
use Careminate\Container\Container;
use Careminate\Environment\Contract\RepositoryInterface as EnvironmentRepositoryInterface;
use Careminate\Environment\Repository as EnvironmentRepository;
use Careminate\Foundation\Contract\ServiceProviderInterface;
use Careminate\Foundation\Exception\ApplicationBootException;
use Careminate\Foundation\Exception\ServiceProviderException;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Throwable;

final class Application
{
    private readonly string $basePath;

    private readonly Container $container;

    /**
     * Successfully registered service providers.
     *
     * @var array<class-string<ServiceProviderInterface>, ServiceProviderInterface>
     */
    private array $providers = [];

    /**
     * Service providers currently being registered.
     *
     * @var array<class-string<ServiceProviderInterface>, true>
     */
    private array $registeringProviders = [];

    private ApplicationState $state = ApplicationState::REGISTERING;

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

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function container(): Container
    {
        return $this->container;
    }


    /**
     * Register a service provider.
     *
     * @template T of ServiceProviderInterface
     *
     * @param string|class-string<T> $provider
     *
     * @return ($provider is class-string<T> ? T : ServiceProviderInterface)
     */
    public function register(
        string $provider
    ): ServiceProviderInterface {
        if (!is_a(
            $provider,
            ServiceProviderInterface::class,
            true
        )) {
            throw new ServiceProviderException(
                sprintf(
                    'Service provider "%s" must implement "%s".',
                    $provider,
                    ServiceProviderInterface::class
                )
            );
        }

        if (isset($this->providers[$provider])) {
            return $this->providers[$provider];
        }

        if ($this->state !== ApplicationState::REGISTERING) {
            throw new ServiceProviderException(
                sprintf(
                    'Cannot register service provider "%s" while the application is in the "%s" state.',
                    $provider,
                    $this->state->name
                )
            );
        }

        if (isset($this->registeringProviders[$provider])) {
            throw new ServiceProviderException(
                sprintf(
                    'Circular service provider registration detected: %s.',
                    implode(
                        ' -> ',
                        [
                            ...array_keys(
                                $this->registeringProviders
                            ),
                            $provider,
                        ]
                    )
                )
            );
        }

        $this->registeringProviders[$provider] = true;

        try {
            $instance = $this->container->make($provider);

            $instance->register();

            $this->providers[$provider] = $instance;

            return $instance;
        } catch (ServiceProviderException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ServiceProviderException(
                sprintf(
                    'Failed to register service provider "%s".',
                    $provider
                ),
                0,
                $exception
            );
        } finally {
            unset($this->registeringProviders[$provider]);
        }
    }


    /**
     * Determine whether a provider has been registered.
     *
     * @param class-string<ServiceProviderInterface> $provider
     */
    public function hasProvider(string $provider): bool
    {
        return isset($this->providers[$provider]);
    }

    /**
     * Get all successfully registered service providers.
     *
     * @return list<ServiceProviderInterface>
     */
    public function providers(): array
    {
        return array_values($this->providers);
    }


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

        $this->container->instance(
            Repository::class,
            new Repository()
        );

        $this->container->alias(
            RepositoryInterface::class,
            Repository::class
        );

        $this->container->alias(
            'config',
            Repository::class
        );

        $this->container->instance(
            EnvironmentRepository::class,
            new EnvironmentRepository()
        );

        $this->container->alias(
            EnvironmentRepositoryInterface::class,
            EnvironmentRepository::class
        );

        $this->container->alias(
            'env',
            EnvironmentRepository::class
        );
    }


    /**
     * Get the current application lifecycle state.
     */
    public function state(): ApplicationState
    {
        return $this->state;
    }

    /**
     * Determine whether the application has successfully booted.
     */
    public function isBooted(): bool
    {
        return $this->state === ApplicationState::BOOTED;
    }
    /**
     * Boot all registered service providers.
     */
    public function boot(): void
    {
        if ($this->state === ApplicationState::BOOTED) {
            return;
        }

        if ($this->state === ApplicationState::BOOTING) {
            throw new ApplicationBootException(
                'Recursive application boot detected.'
            );
        }

        if ($this->state === ApplicationState::FAILED) {
            throw new ApplicationBootException(
                'Cannot boot an application that previously failed to boot.'
            );
        }

        if ($this->registeringProviders !== []) {
            throw new ApplicationBootException(
                'Cannot boot the application during service provider registration.'
            );
        }

        $this->state = ApplicationState::BOOTING;

        foreach ($this->providers as $provider) {
            try {
                $provider->boot();
            } catch (Throwable $exception) {
                $this->state = ApplicationState::FAILED;

                throw new ApplicationBootException(
                    sprintf(
                        'Failed to boot service provider "%s".',
                        $provider::class
                    ),
                    0,
                    $exception
                );
            }
        }

        $this->state = ApplicationState::BOOTED;
    }

    /**
     * Get the application's configuration repository.
     */
    public function config(): RepositoryInterface
    {
        return $this->container->make(
            RepositoryInterface::class
        );
    }

    /**
 * Get the application's environment repository.
 */
    public function environment(): EnvironmentRepositoryInterface
    {
        return $this->container->make(
            EnvironmentRepositoryInterface::class
        );
    }
}
