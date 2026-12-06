<?php

declare(strict_types=1);

namespace Careminate\Console\Command;

use Careminate\Console\CommandRegistry;
use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;

final class ListCommand implements CommandInterface
{
    public function __construct(
        private readonly CommandRegistry $commands
    ) {
    }

    public static function name(): string
    {
        return 'list';
    }

    public static function description(): string
    {
        return 'List available commands.';
    }

    public static function usage(): string
    {
        return 'php careminate list';
    }

    public static function maxArguments(): int
    {
        return 0;
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $output->writeln('Careminate Console');
        $output->writeln();
        $output->writeln('Available commands:');
        $output->writeln();

        foreach (
            $this->commands->all() as $name => $command
        ) {
            $output->writeln(
                sprintf(
                    '  %-18s %s',
                    $name,
                    $command::description()
                )
            );
        }

        return ExitCode::Success->value;
    }
}
