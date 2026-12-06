<?php

declare(strict_types=1);

namespace Careminate\Console\Contract;

interface CommandInterface
{
    public static function name(): string;

    public static function description(): string;

    public static function usage(): string;

    public static function maxArguments(): int;

    /**
     * Option name mapped to whether a value is required.
     *
     * @return array<string, bool>
     */
    public static function options(): array;

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int;
}
