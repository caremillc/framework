<?php

declare(strict_types=1);

namespace Careminate\Console\Command;

use Careminate\Console\CommandRegistry;
use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;

final class HelpCommand implements CommandInterface
{
    public function __construct(
        private readonly CommandRegistry $commands
    ) {
    }

    public static function name(): string
    {
        return 'help';
    }

    public static function description(): string
    {
        return 'Display command help.';
    }

    public static function usage(): string
    {
        return 'php careminate help [command]';
    }

    public static function maxArguments(): int
    {
        return 1;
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
        $name = $input->argument(0);

        if ($name === null) {
            $output->writeln('Careminate Console');
            $output->writeln();
            $output->writeln(
                'Usage: php careminate [command] [arguments] [options]'
            );
            $output->writeln();
            $output->writeln(
                'Run "list" to see available commands.'
            );
            $output->writeln(
                'Run "help <command>" for command-specific help.'
            );

            return ExitCode::Success->value;
        }

        $command = $this->commands->definition(
            $name
        );

        $output->writeln(
            $command::name()
        );

        $output->writeln(
            $command::description()
        );

        $output->writeln();

        $output->writeln(
            'Usage: ' . $command::usage()
        );

        return ExitCode::Success->value;
    }
}
