<?php

declare(strict_types=1);

namespace Careminate\Container;

use Careminate\Container\Exception\AutowiringException;
use Careminate\Container\Exception\CircularAliasException;
use Careminate\Container\Exception\CircularDependencyException;
use Careminate\Container\Exception\ContainerException;
use Careminate\Container\Exception\EntryNotFoundException;
use Closure;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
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
    private array $singletons = [];

    /**
     * @var array<string, mixed>
     */
    private array $resolved = [];

    /**
     * @var array<string, string>
     */
    private array $aliases = [];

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

        $this->clearRegistration($id);

        $this->bindings[$id] = $factory;
    }

    /**
     * Register a lazy singleton factory.
     *
     * @param Closure(ContainerInterface): mixed $factory
     */
    public function singleton(string $id, Closure $factory): void
    {
        $this->validateRegistration($id);

        $this->clearRegistration($id);

        $this->bindings[$id] = $factory;
        $this->singletons[$id] = true;
    }

    /**
     * Register an existing object.
     */
    public function instance(string $id, object $instance): void
    {
        $this->validateRegistration($id);

        $this->clearRegistration($id);

        $this->instances[$id] = $instance;
    }

    /**
     * Register an alternative entry identifier.
     */
    public function alias(string $alias, string $target): void
    {
        $this->validateRegistration($alias);

        if ($target === '') {
            throw new ContainerException(
                'Container alias targets cannot be empty.'
            );
        }

        $this->validateAlias($alias, $target);

        $this->clearRegistration($alias);

        $this->aliases[$alias] = $target;
    }

    /**
     * Determine whether an entry is available.
     */
    public function has(string $id): bool
    {
        $id = $this->resolveAlias($id);

        return isset($this->instances[$id])
            || isset($this->bindings[$id]);
    }

    /**
     * Resolve a registered entry.
     */
    public function get(string $id): mixed
    {
        $requestedId = $id;

        $id = $this->resolveAlias($id);

        if (!$this->has($id)) {
            throw new EntryNotFoundException(
                sprintf(
                    'Container entry "%s" is not registered.',
                    $requestedId
                )
            );
        }

        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (array_key_exists($id, $this->resolved)) {
            return $this->resolved[$id];
        }

        // if (isset($this->resolving[$id])) {
        //     $chain = array_map(
        //         static fn (string|int $entry): string => (string) $entry,
        //         array_keys($this->resolving)
        //     );

        //     $chain[] = $id;

        //     throw new CircularDependencyException(
        //         sprintf(
        //             'Circular dependency detected: %s.',
        //             implode(' -> ', $chain)
        //         )
        //     );
        // }

        $this->beginResolution($id);

        // $factory = $this->bindings[$id];

        $factory = $this->bindings[$id];

        $this->resolving[$id] = true;

        try {
            $value = $factory($this);

            if (isset($this->singletons[$id])) {
                $this->resolved[$id] = $value;
            }

            return $value;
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

    /**
     * Resolve a registered class or automatically construct it.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    public function make(string $class): object
    {
        if ($this->has($class) || isset($this->aliases[$class])) {
            $value = $this->get($class);

            if (!$value instanceof $class) {
                throw new AutowiringException(
                    sprintf(
                        'Container entry "%s" must resolve to an instance of "%s"; got "%s".',
                        $class,
                        $class,
                        get_debug_type($value)
                    )
                );
            }

            return $value;
        }

        $this->beginResolution($class);

        try {
            return $this->build($class);
        } catch (ContainerException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new AutowiringException(
                sprintf(
                    'Failed to construct class "%s".',
                    $class
                ),
                0,
                $exception
            );
        } finally {
            unset($this->resolving[$class]);
        }
    }

    /**
     * Construct a concrete class through reflection.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function build(string $class): object
    {
        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new AutowiringException(
                sprintf(
                    'Class "%s" is not instantiable. Register a concrete implementation.',
                    $class
                )
            );
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $arguments[] = $this->resolveParameter($parameter);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private function resolveParameter(
        ReflectionParameter $parameter
    ): object {
        $type = $parameter->getType();

        if (
            !$type instanceof ReflectionNamedType
            || $type->isBuiltin()
            || $type->allowsNull()
            || $parameter->isVariadic()
            || $parameter->isPassedByReference()
            || $parameter->isDefaultValueAvailable()
        ) {
            throw new AutowiringException(
                sprintf(
                    'Cannot automatically resolve constructor parameter "$%s" in "%s".',
                    $parameter->getName(),
                    $parameter->getDeclaringClass()?->getName() ?? 'unknown'
                )
            );
        }

        $class = $type->getName();

        if (!class_exists($class) && !interface_exists($class)) {
            throw new AutowiringException(
                sprintf(
                    'Unsupported dependency type "%s" for parameter "$%s".',
                    $class,
                    $parameter->getName()
                )
            );
        }

        return $this->make($class);
    }

    private function beginResolution(string $id): void
    {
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

        $this->resolving[$id] = true;
    }


    /**
     * Resolve an alias chain to its canonical identifier.
     */
    private function resolveAlias(string $id): string
    {
        while (isset($this->aliases[$id])) {
            $id = $this->aliases[$id];
        }

        return $id;
    }

    /**
     * Reject circular alias definitions before mutating state.
     */
    private function validateAlias(string $alias, string $target): void
    {
        $chain = [$alias];

        while (true) {
            $chain[] = $target;

            if ($target === $alias) {
                throw new CircularAliasException(
                    sprintf(
                        'Circular alias detected: %s.',
                        implode(' -> ', $chain)
                    )
                );
            }

            if (!isset($this->aliases[$target])) {
                return;
            }

            $target = $this->aliases[$target];
        }
    }

    /**
     * Remove the previous definition and cached value.
     */
    private function clearRegistration(string $id): void
    {
        unset(
            $this->bindings[$id],
            $this->instances[$id],
            $this->singletons[$id],
            $this->resolved[$id],
            $this->aliases[$id]
        );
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
