<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Database\Migration\Migrator;

abstract class MigrationCommand implements CommandInterface
{
    public function __construct(
        protected readonly Migrator $migrator
    ) {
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
        ];
    }

    protected function connection(
        InputInterface $input
    ): ?string {
        $connection = $input->option(
            'connection'
        );

        if ($connection === null) {
            return null;
        }

        if (
            !is_string($connection)
            || preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $connection
            ) !== 1
        ) {
            throw new InvalidInputException(
                'Invalid migration connection name.'
            );
        }

        return $connection;
    }

    protected function requireForce(
        InputInterface $input
    ): void {
        if ($input->option('force') !== true) {
            throw new InvalidInputException(
                'Explicit approval is required. '
                . 'Use --force after reviewing the migration.'
            );
        }
    }
}
