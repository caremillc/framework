<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Migration\Exception\MigrationException;
use Closure;
use Throwable;

final class Migrator
{
    public function __construct(
        private readonly ConnectionManagerInterface $database,
        private readonly MigrationLoader $loader,
        private readonly MigrationLock $lock
    ) {
    }

    /**
     * @return list<array{
     *     migration: string,
     *     status: 'pending'|'applied'|'missing',
     *     batch: int|null
     * }>
     */
    public function status(
        ?string $connection = null
    ): array {
        return $this->lock->synchronized(
            function () use ($connection): array {
                $database = $this->database
                    ->connection($connection);

                $repository = new MigrationRepository(
                    $database
                );

                $files = $this->loader->discover();

                $history = [];

                foreach ($repository->applied() as $record) {
                    $history[$record->name] = $record->batch;
                }

                $names = array_unique([
                    ...array_keys($files),
                    ...array_keys($history),
                ]);

                sort($names, SORT_STRING);

                $status = [];

                foreach ($names as $name) {
                    $batch = $history[$name] ?? null;

                    $state = match (true) {
                        !isset($files[$name]) => 'missing',
                        $batch !== null => 'applied',
                        default => 'pending',
                    };

                    $status[] = [
                        'migration' => $name,
                        'status' => $state,
                        'batch' => $batch,
                    ];
                }

                return $status;
            }
        );
    }

    /**
     * @return list<string>
     */
    public function migrate(
        ?string $connection = null
    ): array {
        return $this->lock->synchronized(
            function () use ($connection): array {
                $database = $this->database
                    ->connection($connection);

                $this->assertIdle($database);

                $files = $this->loader->discover();

                $repository = new MigrationRepository(
                    $database
                );

                $history = $repository->applied();

                $this->assertHistoryAvailable(
                    $history,
                    $files
                );

                $applied = [];

                foreach ($history as $record) {
                    $applied[$record->name] = true;
                }

                $pending = [];

                foreach ($files as $name => $path) {
                    if (!isset($applied[$name])) {
                        $pending[$name] = $this->loader
                            ->load($name);
                    }
                }

                if ($pending === []) {
                    return [];
                }

                $repository->initialize();

                $batch = $repository->nextBatch();

                $completed = [];

                foreach ($pending as $name => $migration) {
                    $this->runOperation(
                        $database,
                        $name,
                        function () use (
                            $database,
                            $migration,
                            $repository,
                            $name,
                            $batch
                        ): void {
                            $migration->up($database);

                            $repository->record(
                                $name,
                                $batch
                            );
                        }
                    );

                    $completed[] = $name;
                }

                return $completed;
            }
        );
    }

    /**
     * @return list<string>
     */
    public function rollback(
        ?string $connection = null
    ): array {
        return $this->lock->synchronized(
            function () use ($connection): array {
                $database = $this->database
                    ->connection($connection);

                $this->assertIdle($database);

                $repository = new MigrationRepository(
                    $database
                );

                $files = $this->loader->discover();

                $this->assertHistoryAvailable(
                    $repository->applied(),
                    $files
                );

                $records = $repository->latestBatch();

                $migrations = [];

                foreach ($records as $record) {
                    $migrations[$record->name] =
                        $this->loader->load($record->name);
                }

                $completed = [];

                foreach ($migrations as $name => $migration) {
                    $this->runOperation(
                        $database,
                        $name,
                        function () use (
                            $database,
                            $migration,
                            $repository,
                            $name
                        ): void {
                            $migration->down($database);

                            $repository->remove($name);
                        }
                    );

                    $completed[] = $name;
                }

                return $completed;
            }
        );
    }

    /**
     * @param list<MigrationRecord> $history
     * @param array<string, string> $files
     */
    private function assertHistoryAvailable(
        array $history,
        array $files
    ): void {
        foreach ($history as $record) {
            if (!isset($files[$record->name])) {
                throw new MigrationException(
                    'Previously applied migration is missing: '
                    . $record->name
                );
            }
        }
    }

    private function assertIdle(
        ConnectionInterface $database
    ): void {
        if ($database->pdo()->inTransaction()) {
            throw new MigrationException(
                'Cannot migrate inside an existing transaction.'
            );
        }
    }

    /**
     * @param Closure(): void $operation
     */
    private function runOperation(
        ConnectionInterface $database,
        string $migration,
        Closure $operation
    ): void {
        $pdo = $database->pdo();

        $transactional = $database->driver() === 'sqlite';

        try {
            $this->assertIdle($database);

            if (
                $transactional
                && !$pdo->beginTransaction()
            ) {
                throw new MigrationException(
                    'Unable to begin migration transaction.'
                );
            }

            $operation();

            if ($transactional) {
                if (
                    !$pdo->inTransaction()
                    || !$pdo->commit()
                ) {
                    throw new MigrationException(
                        'Migration transaction ended unexpectedly.'
                    );
                }
            } elseif ($pdo->inTransaction()) {
                throw new MigrationException(
                    'Migration left an unexpected transaction open.'
                );
            }
        } catch (Throwable $exception) {
            try {
                if (
                    $pdo->inTransaction()
                    && !$pdo->rollBack()
                ) {
                    throw new MigrationException(
                        'Unable to roll back migration transaction.'
                    );
                }
            } catch (Throwable $rollbackFailure) {
                throw new MigrationException(
                    'Migration rollback failed: '
                    . $migration
                    . '. Database state requires inspection.',
                    0,
                    $rollbackFailure
                );
            }

            throw new MigrationException(
                'Migration operation failed: '
                . $migration
                . '. Inspect database state before retrying.',
                0,
                $exception
            );
        }
    }
}
