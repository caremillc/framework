<?php

declare(strict_types=1);

namespace Careminate\Console\Contract;

interface InputInterface
{
    public function command(): string;

    public function argument(
        int $index,
        ?string $default = null
    ): ?string;

    /**
     * @return list<string>
     */
    public function arguments(): array;

    public function option(string $name): string|bool|null;

    public function hasOption(string $name): bool;

    /**
     * @return array<string, string|bool>
     */
    public function options(): array;
}
