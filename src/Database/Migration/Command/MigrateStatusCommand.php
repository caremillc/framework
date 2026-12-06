<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Command;

use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Careminate\Database\Migration\Exception\MigrationException;

final class MigrateStatusCommand extends MigrationCommand
{
    public static function name(): string
    {
        return 'migrate:status';
    }

    public static function description(): string
    {
        return 'Display database migration status.';
    }

    public static function usage(): string
    {
        return 'php careminate migrate:status '
            . '[--connection=sqlite] [--json]';
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [
            'connection' => true,
            'json' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        try {
            $status = $this->migrator->status(
                $this->connection($input)
            );
        } catch (MigrationException $exception) {
            $output->error(
                $exception->getMessage()
            );

            return ExitCode::Failure->value;
        }

        if ($input->hasOption('json')) {
            $output->writeln(
                json_encode(
                    $status,
                    JSON_THROW_ON_ERROR
                    | JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_SLASHES
                )
            );
        } else {
            $output->writeln(
                sprintf(
                    '%-10s %-8s %s',
                    'STATUS',
                    'BATCH',
                    'MIGRATION'
                )
            );

            foreach ($status as $migration) {
                $output->writeln(
                    sprintf(
                        '%-10s %-8s %s',
                        $migration['status'],
                        $migration['batch'] ?? '-',
                        $migration['migration']
                    )
                );
            }

            $output->writeln();

            $output->writeln(
                sprintf(
                    'Total migrations: %d',
                    count($status)
                )
            );
        }

        foreach ($status as $migration) {
            if ($migration['status'] === 'missing') {
                return ExitCode::Failure->value;
            }
        }

        return ExitCode::Success->value;
    }
}
