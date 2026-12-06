<?php

declare(strict_types=1);

namespace Careminate\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\ConsoleException;
use Careminate\Console\Exception\InvalidInputException;

final class ConsoleApplication
{
    public function __construct(
        private readonly CommandRegistry $commands
    ) {
    }

    public function run(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $name = $input->command();

        $definition = $this->commands->definition(
            $name
        );

        if ($input->hasOption('help')) {
            if (
                $input->option('help') !== true
                || count($input->options()) !== 1
                || $input->arguments() !== []
            ) {
                throw new InvalidInputException(
                    'The --help flag must be used on its own.'
                );
            }

            $output->writeln(
                $definition::description()
            );

            $output->writeln();

            $output->writeln(
                'Usage: ' . $definition::usage()
            );

            return ExitCode::Success->value;
        }

        $this->validate(
            $definition,
            $input
        );

        $command = $this->commands->resolve(
            $name
        );

        $exitCode = $command->execute(
            $input,
            $output
        );

        if ($exitCode < 0 || $exitCode > 255) {
            throw new ConsoleException(
                'Console command returned an invalid exit code.'
            );
        }

        return $exitCode;
    }

    /**
     * @param class-string<CommandInterface> $command
     */
    private function validate(
        string $command,
        InputInterface $input
    ): void {
        if (
            count($input->arguments())
            > $command::maxArguments()
        ) {
            throw new InvalidInputException(
                'Too many positional arguments.'
            );
        }

        $definitions = $command::options();

        foreach ($input->options() as $name => $value) {
            if (!array_key_exists($name, $definitions)) {
                throw new InvalidInputException(
                    'Unknown option for this command.'
                );
            }

            if (
                $definitions[$name]
                && !is_string($value)
            ) {
                throw new InvalidInputException(
                    'Command option requires a value.'
                );
            }

            if (
                !$definitions[$name]
                && $value !== true
            ) {
                throw new InvalidInputException(
                    'Boolean option cannot accept a value.'
                );
            }
        }
    }
}
