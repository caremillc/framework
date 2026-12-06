<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Migration;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\Migration\Exception\MigrationException;
use Careminate\Database\Migration\MigrationRepository;
use PHPUnit\Framework\TestCase;

final class MigrationRepositoryTest extends TestCase
{
    private const string FIRST =
        '2026_12_06_000001_create_users';

    private const string SECOND =
        '2026_12_06_000002_create_profiles';

    private Connection $database;

    private MigrationRepository $repository;

    protected function setUp(): void
    {
        $this->database = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->repository = new MigrationRepository(
            $this->database
        );
    }

    protected function tearDown(): void
    {
        $this->database->disconnect();
    }

    public function testRepositoryInitiallyDoesNotExist(): void
    {
        self::assertFalse(
            $this->repository->exists()
        );
    }

    public function testInitializesRepository(): void
    {
        $this->repository->initialize();

        self::assertTrue(
            $this->repository->exists()
        );
    }

    public function testInitializationIsIdempotent(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $this->repository->initialize();

        self::assertCount(
            1,
            $this->repository->applied()
        );
    }

    public function testReturnsEmptyUninitializedHistory(): void
    {
        self::assertSame(
            [],
            $this->repository->applied()
        );

        self::assertFalse(
            $this->repository->exists()
        );
    }

    public function testInitialBatchIsOne(): void
    {
        self::assertSame(
            1,
            $this->repository->nextBatch()
        );

        $this->repository->initialize();

        self::assertSame(
            1,
            $this->repository->nextBatch()
        );
    }

    public function testRecordsAppliedMigration(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $history = $this->repository->applied();

        self::assertCount(1, $history);

        self::assertSame(
            self::FIRST,
            $history[0]->name
        );

        self::assertSame(
            1,
            $history[0]->batch
        );
    }

    public function testCalculatesNextBatch(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            3
        );

        self::assertSame(
            4,
            $this->repository->nextBatch()
        );
    }

    public function testReturnsLatestBatchInReverseOrder(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $this->repository->record(
            self::SECOND,
            1
        );

        $history = $this->repository->latestBatch();

        self::assertSame(
            [self::SECOND, self::FIRST],
            array_map(
                static fn ($record): string =>
                    $record->name,
                $history
            )
        );
    }

    public function testReturnsOnlyLatestBatch(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $this->repository->record(
            self::SECOND,
            2
        );

        $history = $this->repository->latestBatch();

        self::assertCount(1, $history);

        self::assertSame(
            self::SECOND,
            $history[0]->name
        );
    }

    public function testRemovesMigrationHistory(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $this->repository->remove(
            self::FIRST
        );

        self::assertSame(
            [],
            $this->repository->applied()
        );
    }

    public function testRejectsDuplicateMigration(): void
    {
        $this->repository->initialize();

        $this->repository->record(
            self::FIRST,
            1
        );

        $this->expectException(
            QueryException::class
        );

        $this->repository->record(
            self::FIRST,
            2
        );
    }

    public function testRejectsInvalidBatch(): void
    {
        $this->repository->initialize();

        $this->expectException(
            MigrationException::class
        );

        $this->repository->record(
            self::FIRST,
            0
        );
    }
}
