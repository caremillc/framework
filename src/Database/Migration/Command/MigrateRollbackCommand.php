<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Command;

use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Careminate\Database\Migration\Exception\MigrationException;

final class MigrateRollbackCommand extends MigrationCommand
{
    public static function name(): string
    {
        return 'migrate:rollback';
    }

    public static function description(): string
    {
        return 'Roll back the latest migration batch.';
    }

    public static function usage(): string
    {
        return 'php careminate migrate:rollback '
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
            $migrations = $this->migrator->rollback(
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
                'No migrations to roll back.'
            );

            return ExitCode::Success->value;
        }

        foreach ($migrations as $migration) {
            $output->writeln(
                'Rolled back: ' . $migration
            );
        }

        $output->writeln();

        $output->writeln(
            sprintf(
                'Migrations rolled back: %d',
                count($migrations)
            )
        );

        return ExitCode::Success->value;
    }
}
