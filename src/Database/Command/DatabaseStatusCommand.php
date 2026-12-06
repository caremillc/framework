<?php

declare(strict_types=1);

namespace Careminate\Database\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\ExitCode;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Exception\DatabaseException;

final class DatabaseStatusCommand implements CommandInterface
{
    public function __construct(
        private readonly ConnectionManagerInterface $database
    ) {
    }

    public static function name(): string
    {
        return 'db:status';
    }

    public static function description(): string
    {
        return 'Check database connectivity.';
    }

    public static function usage(): string
    {
        return 'php careminate db:status '
            . '[--connection=sqlite] [--json]';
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
        return [
            'connection' => true,
            'json' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $name = $input->option('connection');

        if (
            $name !== null
            && (
                !is_string($name)
                || preg_match(
                    '/^[a-zA-Z0-9_-]+$/D',
                    $name
                ) !== 1
            )
        ) {
            throw new InvalidInputException(
                'Invalid database connection name.'
            );
        }

        $status = [
            'connection' => $name ?? 'default',
            'driver' => null,
            'connected' => false,
        ];

        try {
            $connection = $this->database
                ->connection($name);

            $status['connection'] = $connection->name();

            $status['driver'] = $connection->driver();

            $result = $connection->scalar(
                'SELECT 1'
            );

            $status['connected'] = $result === 1
                || $result === '1';
        } catch (DatabaseException) {
            $status = [
                'connection' => $name ?? 'default',
                'driver' => null,
                'connected' => false,
            ];
        }

        if ($input->hasOption('json')) {
            $output->writeln(
                json_encode(
                    $status,
                    JSON_THROW_ON_ERROR
                        | JSON_PRETTY_PRINT
                )
            );
        } else {
            $output->writeln(
                'Connection: ' . $status['connection']
            );

            $output->writeln(
                'Driver: '
                    . ($status['driver'] ?? 'unknown')
            );

            $output->writeln(
                'Status: '
                    . (
                        $status['connected']
                        ? 'connected'
                        : 'unavailable'
                    )
            );
        }

        return $status['connected']
            ? ExitCode::Success->value
            : ExitCode::Failure->value;
    }
}
