<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Transaction;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Exception\ConnectionException;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Transaction\Exception\TransactionException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TransactionManagerTest extends TestCase
{
    private Connection $database;

    protected function setUp(): void
    {
        $this->database = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->database->execute(
            'CREATE TABLE entries (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE
            )'
        );
    }

    protected function tearDown(): void
    {
        $transactions = $this->database->transactions();

        if ($transactions->isFailed()) {
            $transactions->recover();
        }

        while ($transactions->isActive()) {
            $transactions->rollBack();
        }

        if ($this->database->pdo()->inTransaction()) {
            $this->database->pdo()->rollBack();
        }

        $this->database->disconnect();
    }

    private function insert(string $name): void
    {
        $this->database->table('entries')
            ->insert(['name' => $name]);
    }

    private function countEntries(): int
    {
        return $this->database
            ->table('entries')
            ->count();
    }

    public function testTransactionManagerIsShared(): void
    {
        self::assertSame(
            $this->database->transactions(),
            $this->database->transactions()
        );
    }

    public function testTransactionManagerIsLazy(): void
    {
        $database = new Connection(
            'lazy',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $database->transactions();

        self::assertFalse($database->isConnected());
        self::assertSame(0, $database->transactionLevel());
        self::assertFalse($database->inTransaction());
    }

    public function testBeginsTransaction(): void
    {
        $this->database->beginTransaction();

        self::assertSame(
            1,
            $this->database->transactionLevel()
        );

        self::assertTrue(
            $this->database->pdo()->inTransaction()
        );
    }

    public function testCommitsTransaction(): void
    {
        $this->database->beginTransaction();

        $this->insert('committed');

        $this->database->commit();

        self::assertSame(1, $this->countEntries());

        self::assertFalse(
            $this->database->inTransaction()
        );
    }

    public function testRollsBackTransaction(): void
    {
        $this->database->beginTransaction();

        $this->insert('discarded');

        $this->database->rollBack();

        self::assertSame(0, $this->countEntries());

        self::assertSame(
            0,
            $this->database->transactionLevel()
        );
    }

    public function testRejectsCommitWithoutTransaction(): void
    {
        $this->expectException(
            TransactionException::class
        );

        $this->database->commit();
    }

    public function testRejectsRollbackWithoutTransaction(): void
    {
        $this->expectException(
            TransactionException::class
        );

        $this->database->rollBack();
    }

    public function testCallbackReturnsValue(): void
    {
        $result = $this->database->transaction(
            static fn (
                ConnectionInterface $database
            ): int => 42
        );

        self::assertSame(42, $result);
    }


    public function testCallbackReturnsNull(): void
    {
        $result = $this->database->transaction(
            static fn (
                ConnectionInterface $database
            ): mixed => $database
                ->table('entries')
                ->where('id', '=', 999)
                ->value('name')
        );

        self::assertNull($result);

        self::assertSame(
            0,
            $this->database->transactionLevel()
        );

        self::assertFalse(
            $this->database->inTransaction()
        );
    }


    public function testCommitsSuccessfulCallback(): void
    {
        $this->database->transaction(
            function (
                ConnectionInterface $database
            ): void {
                $this->insert('successful');
            }
        );

        self::assertSame(1, $this->countEntries());
        self::assertFalse($this->database->inTransaction());
    }

    public function testRollsBackFailedCallback(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): never {
                    $this->insert('discarded');

                    throw new RuntimeException(
                        'Expected callback failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Expected callback failure.',
                $exception->getMessage()
            );
        }

        self::assertSame(0, $this->countEntries());
        self::assertFalse($this->database->inTransaction());
    }

    public function testPreservesOriginalException(): void
    {
        $expected = new RuntimeException(
            'Original exception.'
        );

        try {
            $this->database->transaction(
                static function (
                    ConnectionInterface $database
                ) use ($expected): never {
                    throw $expected;
                }
            );
        } catch (RuntimeException $actual) {
            self::assertSame($expected, $actual);
        }
    }

    public function testSupportsNestedTransactions(): void
    {
        $this->database->beginTransaction();
        $this->database->beginTransaction();

        self::assertSame(
            2,
            $this->database->transactionLevel()
        );

        $this->database->commit();

        self::assertSame(
            1,
            $this->database->transactionLevel()
        );

        $this->database->commit();

        self::assertSame(
            0,
            $this->database->transactionLevel()
        );
    }

    public function testNestedCommitIsNotPermanent(): void
    {
        $this->database->beginTransaction();
        $this->database->beginTransaction();

        $this->insert('nested');

        $this->database->commit();
        $this->database->rollBack();

        self::assertSame(0, $this->countEntries());
    }

    public function testNestedRollbackPreservesOuterChanges(): void
    {
        $this->database->beginTransaction();

        $this->insert('outer');

        $this->database->beginTransaction();

        $this->insert('inner');

        $this->database->rollBack();
        $this->database->commit();

        self::assertSame(
            [['name' => 'outer']],
            $this->database->table('entries')
                ->select(['name'])
                ->get()
        );
    }

    public function testSupportsThreeTransactionLevels(): void
    {
        $this->database->beginTransaction();
        $this->insert('first');

        $this->database->beginTransaction();
        $this->insert('second');

        $this->database->beginTransaction();
        $this->insert('third');

        $this->database->rollBack();
        $this->database->commit();
        $this->database->commit();

        self::assertSame(2, $this->countEntries());
    }

    public function testSupportsNestedCallbacks(): void
    {
        $this->database->transaction(
            function (
                ConnectionInterface $database
            ): void {
                $this->insert('outer');

                $database->transaction(
                    function (
                        ConnectionInterface $connection
                    ): void {
                        $this->insert('inner');
                    }
                );
            }
        );

        self::assertSame(2, $this->countEntries());
    }

    public function testOuterCallbackCanCatchInnerFailure(): void
    {
        $this->database->transaction(
            function (
                ConnectionInterface $database
            ): void {
                $this->insert('outer');

                try {
                    $database->transaction(
                        function (
                            ConnectionInterface $connection
                        ): never {
                            $this->insert('inner');

                            throw new RuntimeException(
                                'Inner failure.'
                            );
                        }
                    );
                } catch (RuntimeException $exception) {
                    self::assertSame(
                        'Inner failure.',
                        $exception->getMessage()
                    );
                }

                $this->insert('continued');
            }
        );

        self::assertSame(
            [
                ['name' => 'outer'],
                ['name' => 'continued'],
            ],
            $this->database->table('entries')
                ->select(['name'])
                ->orderBy('id')
                ->get()
        );
    }

    public function testPropagatedInnerFailureRollsBackOuter(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): void {
                    $this->insert('outer');

                    $database->transaction(
                        function (
                            ConnectionInterface $connection
                        ): never {
                            $this->insert('inner');

                            throw new RuntimeException(
                                'Nested failure.'
                            );
                        }
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Nested failure.',
                $exception->getMessage()
            );
        }

        self::assertSame(0, $this->countEntries());
    }

    public function testRejectsManualCallbackCommit(): void
    {
        $this->expectException(
            TransactionException::class
        );

        $this->database->transaction(
            static function (
                ConnectionInterface $database
            ): void {
                $database->commit();
            }
        );
    }

    public function testRejectsManualCallbackRollback(): void
    {
        $this->expectException(
            TransactionException::class
        );

        $this->database->transaction(
            static function (
                ConnectionInterface $database
            ): void {
                $database->rollBack();
            }
        );
    }

    public function testAllowsBalancedManualNestedTransaction(): void
    {
        $this->database->transaction(
            function (
                ConnectionInterface $database
            ): void {
                $database->beginTransaction();

                $this->insert('nested');

                $database->commit();
            }
        );

        self::assertSame(1, $this->countEntries());
    }

    public function testUnwindsUnbalancedCallbackLevels(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): void {
                    $this->insert('outer');

                    $database->beginTransaction();

                    $this->insert('inner');
                }
            );

            self::fail(
                'Unbalanced transaction was accepted.'
            );
        } catch (TransactionException) {
            self::assertSame(0, $this->countEntries());

            self::assertSame(
                0,
                $this->database->transactionLevel()
            );
        }
    }

    public function testRejectsUnmanagedPdoTransaction(): void
    {
        $this->database->pdo()->beginTransaction();

        $this->expectException(
            TransactionException::class
        );

        $this->database->beginTransaction();
    }

    public function testDetectsUnexpectedExternalCommit(): void
    {
        $this->database->beginTransaction();

        $this->insert('committed externally');

        $this->database->pdo()->commit();

        try {
            $this->database->commit();

            self::fail(
                'Invalid transaction state was accepted.'
            );
        } catch (TransactionException) {
            self::assertTrue(
                $this->database
                    ->transactions()
                    ->isFailed()
            );
        }
    }

    public function testRecoversFailedTransactionState(): void
    {
        $this->database->beginTransaction();

        $this->database->pdo()->rollBack();

        try {
            $this->database->commit();
        } catch (TransactionException) {
            $this->database->transactions()->recover();
        }

        self::assertSame(
            0,
            $this->database->transactionLevel()
        );

        self::assertFalse(
            $this->database->transactions()->isFailed()
        );

        $this->database->transaction(
            function (
                ConnectionInterface $database
            ): void {
                $this->insert('recovered');
            }
        );

        self::assertSame(1, $this->countEntries());
    }

    public function testRejectsDisconnectDuringManagedTransaction(): void
    {
        $this->database->beginTransaction();

        $this->expectException(
            TransactionException::class
        );

        $this->database->disconnect();
    }

    public function testRejectsDisconnectDuringUnmanagedTransaction(): void
    {
        $this->database->pdo()->beginTransaction();

        $this->expectException(
            ConnectionException::class
        );

        $this->database->disconnect();
    }

    public function testRollsBackDatabaseConstraintFailure(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): void {
                    $this->insert('duplicate');
                    $this->insert('duplicate');
                }
            );

            self::fail(
                'Duplicate record was accepted.'
            );
        } catch (QueryException) {
            self::assertSame(0, $this->countEntries());
            self::assertFalse($this->database->inTransaction());
        }
    }

    public function testSchemaCreationParticipatesInTransaction(): void
    {
        $this->database->beginTransaction();

        $this->database->schema()->create(
            'temporary_entries',
            static function (Blueprint $table): void {
                $table->id();
                $table->string('name');
            }
        );

        self::assertSame(
            1,
            $this->database->transactionLevel()
        );

        $this->database->rollBack();

        self::assertFalse(
            $this->database->schema()
                ->hasTable('temporary_entries')
        );
    }

    public function testConnectionTransactionStatesAreIndependent(): void
    {
        $secondary = new Connection(
            'secondary',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->database->beginTransaction();

        self::assertSame(
            1,
            $this->database->transactionLevel()
        );

        self::assertSame(
            0,
            $secondary->transactionLevel()
        );

        self::assertFalse($secondary->isConnected());
    }
}
