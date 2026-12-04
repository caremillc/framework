<?php

declare(strict_types=1);

namespace Careminate\Container;

use Careminate\Container\Exception\CircularDependencyException;
use Careminate\Container\Exception\ContainerException;
use Careminate\Container\Exception\EntryNotFoundException;
use Closure;
use Psr\Container\ContainerInterface;
use Throwable;

final class Container implements ContainerInterface
{
    /**
     * @var array<string, Closure(ContainerInterface): mixed>
     */
    private array $bindings = [];

    /**
     * @var array<string, object>
     */
    private array $instances = [];

    /**
     * @var array<string, true>
     */
    private array $resolving = [];

    /**
     * Register a transient factory.
     *
     * @param Closure(ContainerInterface): mixed $factory
     */
    public function bind(string $id, Closure $factory): void
    {
        $this->validateRegistration($id);

        unset($this->instances[$id]);

        $this->bindings[$id] = $factory;
    }

    /**
     * Register an existing object.
     */
    public function instance(string $id, object $instance): void
    {
        $this->validateRegistration($id);

        unset($this->bindings[$id]);

        $this->instances[$id] = $instance;
    }

    /**
     * Determine whether an entry is registered.
     */
    public function has(string $id): bool
    {
        return isset($this->instances[$id])
            || isset($this->bindings[$id]);
    }

    /**
     * Resolve a registered entry.
     */
    public function get(string $id): mixed
    {
        if (!$this->has($id)) {
            throw new EntryNotFoundException(
                sprintf(
                    'Container entry "%s" is not registered.',
                    $id
                )
            );
        }

        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->resolving[$id])) {
            $chain = array_map(
                static fn (string|int $entry): string => (string) $entry,
                array_keys($this->resolving)
            );

            $chain[] = $id;

            throw new CircularDependencyException(
                sprintf(
                    'Circular dependency detected: %s.',
                    implode(' -> ', $chain)
                )
            );
        }

        $factory = $this->bindings[$id];

        $this->resolving[$id] = true;

        try {
            return $factory($this);
        } catch (CircularDependencyException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ContainerException(
                sprintf(
                    'Failed to resolve container entry "%s".',
                    $id
                ),
                0,
                $exception
            );
        } finally {
            unset($this->resolving[$id]);
        }
    }

    private function validateRegistration(string $id): void
    {
        if ($id === '') {
            throw new ContainerException(
                'Container entry identifiers cannot be empty.'
            );
        }

        if ($this->resolving !== []) {
            throw new ContainerException(
                'Container entries cannot be registered during resolution.'
            );
        }
    }
}
