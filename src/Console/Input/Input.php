<?php

declare(strict_types=1);

namespace Careminate\Console\Input;

use Careminate\Console\Contract\InputInterface;

final class Input implements InputInterface
{
    /**
     * @param list<string> $arguments
     * @param array<string, string|bool> $options
     */
    public function __construct(
        private readonly string $command,
        private readonly array $arguments = [],
        private readonly array $options = []
    ) {
    }

    public function command(): string
    {
        return $this->command;
    }

    public function argument(
        int $index,
        ?string $default = null
    ): ?string {
        return $this->arguments[$index] ?? $default;
    }

    /**
     * @return list<string>
     */
    public function arguments(): array
    {
        return $this->arguments;
    }

    public function option(
        string $name
    ): string|bool|null {
        return $this->options[$name] ?? null;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists(
            $name,
            $this->options
        );
    }

    /**
     * @return array<string, string|bool>
     */
    public function options(): array
    {
        return $this->options;
    }
}
