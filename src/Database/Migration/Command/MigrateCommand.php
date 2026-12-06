<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Command;

use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Careminate\Database\Migration\Exception\MigrationException;

final class MigrateCommand extends MigrationCommand
{
    public static function name(): string
    {
        return 'migrate';
    }

    public static function description(): string
    {
        return 'Apply pending database migrations.';
    }

    public static function usage(): string
    {
        return 'php careminate migrate '
            . '[--connection=sqlite] --force';
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [
            'connection' => true,
            'force' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $this->requireForce($input);

        try {
            $migrations = $this->migrator->migrate(
                $this->connection($input)
            );
        } catch (MigrationException $exception) {
            $output->error(
                $exception->getMessage()
            );

            return ExitCode::Failure->value;
        }

        if ($migrations === []) {
            $output->writeln(
                'No pending migrations.'
            );

            return ExitCode::Success->value;
        }

        foreach ($migrations as $migration) {
            $output->writeln(
                'Applied: ' . $migration
            );
        }

        $output->writeln();

        $output->writeln(
            sprintf(
                'Migrations applied: %d',
                count($migrations)
            )
        );

        return ExitCode::Success->value;
    }
}
