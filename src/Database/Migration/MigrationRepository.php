<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationRepositoryInterface;
use Careminate\Database\Migration\Exception\MigrationException;

final class MigrationRepository implements MigrationRepositoryInterface
{
    private const string TABLE = 'careminate_migrations';

    public function __construct(
        private readonly ConnectionInterface $database
    ) {
    }

    public function exists(): bool
    {
        $sql = match ($this->database->driver()) {
            'sqlite' =>
                'SELECT COUNT(*) FROM sqlite_master
                 WHERE type = ?
                 AND name = ?',

            'mysql' =>
                'SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                 AND table_type = ?
                 AND table_name = ?',

            default => throw new MigrationException(
                'Unsupported migration database driver.'
            ),
        };

        $type = $this->database->driver() === 'sqlite'
            ? 'table'
            : 'BASE TABLE';

        $result = $this->database->scalar(
            $sql,
            [$type, self::TABLE]
        );

        return $result === 1 || $result === '1';
    }

    public function initialize(): void
    {
        $sql = match ($this->database->driver()) {
            'sqlite' =>
                'CREATE TABLE IF NOT EXISTS careminate_migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration VARCHAR(191) NOT NULL UNIQUE,
                    batch INTEGER NOT NULL
                )',

            'mysql' =>
                'CREATE TABLE IF NOT EXISTS careminate_migrations (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    migration VARCHAR(191) NOT NULL,
                    batch INT UNSIGNED NOT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY migrations_name_unique (migration)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

            default => throw new MigrationException(
                'Unsupported migration database driver.'
            ),
        };

        $this->database->execute($sql);
    }

    /**
     * @return list<MigrationRecord>
     */
    public function applied(): array
    {
        if (!$this->exists()) {
            return [];
        }

        $rows = $this->database
            ->table(self::TABLE)
            ->select(['migration', 'batch'])
            ->orderBy('id')
            ->get();

        return array_map(
            $this->hydrate(...),
            $rows
        );
    }

    public function nextBatch(): int
    {
        if (!$this->exists()) {
            return 1;
        }

        $batch = $this->database
            ->table(self::TABLE)
            ->max('batch');

        if ($batch === null) {
            return 1;
        }

        $number = $this->positiveInteger($batch);

        if ($number >= 2147483647) {
            throw new MigrationException(
                'Migration batch limit exceeded.'
            );
        }

        return $number + 1;
    }

    /**
     * @return list<MigrationRecord>
     */
    public function latestBatch(): array
    {
        if (!$this->exists()) {
            return [];
        }

        $batch = $this->database
            ->table(self::TABLE)
            ->max('batch');

        if ($batch === null) {
            return [];
        }

        $rows = $this->database
            ->table(self::TABLE)
            ->select(['migration', 'batch'])
            ->where(
                'batch',
                '=',
                $this->positiveInteger($batch)
            )
            ->orderBy('id', 'DESC')
            ->get();

        return array_map(
            $this->hydrate(...),
            $rows
        );
    }

    public function record(
        string $migration,
        int $batch
    ): void {
        if (
            !MigrationLoader::validName($migration)
            || $batch < 1
            || $batch > 2147483647
        ) {
            throw new MigrationException(
                'Invalid migration history record.'
            );
        }

        $affected = $this->database
            ->table(self::TABLE)
            ->insert([
                'migration' => $migration,
                'batch' => $batch,
            ]);

        if ($affected !== 1) {
            throw new MigrationException(
                'Unable to record applied migration.'
            );
        }
    }

    public function remove(
        string $migration
    ): void {
        $affected = $this->database
            ->table(self::TABLE)
            ->where(
                'migration',
                '=',
                $migration
            )
            ->delete();

        if ($affected !== 1) {
            throw new MigrationException(
                'Unable to remove migration history.'
            );
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(
        array $row
    ): MigrationRecord {
        $name = $row['migration'] ?? null;

        if (
            !is_string($name)
            || !MigrationLoader::validName($name)
        ) {
            throw new MigrationException(
                'Invalid stored migration identifier.'
            );
        }

        return new MigrationRecord(
            $name,
            $this->positiveInteger(
                $row['batch'] ?? null
            )
        );
    }

    private function positiveInteger(
        mixed $value
    ): int {
        if (
            !is_int($value)
            && !is_string($value)
        ) {
            throw new MigrationException(
                'Invalid stored migration batch.'
            );
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($number === false || $number < 1) {
            throw new MigrationException(
                'Invalid stored migration batch.'
            );
        }

        return $number;
    }
}
