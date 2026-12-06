<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\ExitCode;
use Careminate\Database\Migration\Exception\MigrationException;
use Careminate\Database\Migration\MigrationGenerator;

final class MakeMigrationCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationGenerator $generator
    ) {
    }

    public static function name(): string
    {
        return 'make:migration';
    }

    public static function description(): string
    {
        return 'Generate a new database migration.';
    }

    public static function usage(): string
    {
        return 'php careminate make:migration <name>';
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

        if (
            $name === null
            || $name === ''
        ) {
            throw new InvalidInputException(
                'Migration name is required.'
            );
        }

        try {
            $filename = $this->generator->create(
                $name
            );
        } catch (MigrationException $exception) {
            $output->error(
                $exception->getMessage()
            );

            return ExitCode::Failure->value;
        }

        $output->writeln(
            'Migration created: ' . $filename
        );

        return ExitCode::Success->value;
    }
}
