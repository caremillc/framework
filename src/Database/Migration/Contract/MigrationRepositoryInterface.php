<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Contract;

use Careminate\Database\Migration\MigrationRecord;

interface MigrationRepositoryInterface
{
    public function exists(): bool;

    public function initialize(): void;

    /**
     * @return list<MigrationRecord>
     */
    public function applied(): array;

    public function nextBatch(): int;

    /**
     * @return list<MigrationRecord>
     */
    public function latestBatch(): array;

    public function record(
        string $migration,
        int $batch
    ): void;

    public function remove(
        string $migration
    ): void;
}
