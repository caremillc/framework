<?php

declare(strict_types=1);

namespace Careminate\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Exception\ConsoleException;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Container\Container;
use ReflectionClass;

final class CommandRegistry
{
    /**
     * @var array<string, class-string<CommandInterface>>
     */
    private array $commands = [];

    public function __construct(
        private readonly Container $container
    ) {
    }

    /**
     * @param class-string<CommandInterface> $command
     */
    public function register(string $command): void
    {
        $reflection = new ReflectionClass($command);

        if (!$reflection->isInstantiable()) {
            throw new ConsoleException(
                'Console command must be instantiable.'
            );
        }

        $name = $command::name();

        if (
            preg_match(
                '/^[a-z][a-z0-9:_-]*$/D',
                $name
            ) !== 1
        ) {
            throw new ConsoleException(
                'Invalid registered command name.'
            );
        }

        if (isset($this->commands[$name])) {
            throw new ConsoleException(
                sprintf(
                    'Console command "%s" is already registered.',
                    $name
                )
            );
        }

        $this->commands[$name] = $command;
    }

    public function has(string $name): bool
    {
        return isset($this->commands[$name]);
    }

    /**
     * @return class-string<CommandInterface>
     */
    public function definition(string $name): string
    {
        return $this->commands[$name]
            ?? throw new InvalidInputException(
                'Unknown console command. Run "list" to see available commands.'
            );
    }

    public function resolve(
        string $name
    ): CommandInterface {
        return $this->container->make(
            $this->definition($name)
        );
    }

    /**
     * @return array<string, class-string<CommandInterface>>
     */
    public function all(): array
    {
        $commands = $this->commands;

        ksort($commands, SORT_STRING);

        return $commands;
    }

    public function count(): int
    {
        return count($this->commands);
    }
}
