<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Exception\ConnectionException;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\Parameter;
use Careminate\Tests\Fixtures\Database\RecordingConnector;
use InvalidArgumentException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class ConnectionTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->connection->execute(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                active INTEGER NOT NULL,
                email TEXT NULL
            )'
        );
    }

    protected function tearDown(): void
    {
        $pdo = $this->connection->pdo();

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $this->connection->disconnect();
    }

    private function insertUser(
        string $name = 'Example'
    ): void {
        $this->connection->execute(
            'INSERT INTO users (name, active)
             VALUES (:name, :active)',
            [
                'name' => $name,
                'active' => true,
            ]
        );
    }

    public function testImplementsConnectionContract(): void
    {
        self::assertInstanceOf(
            ConnectionInterface::class,
            $this->connection
        );
    }

    public function testExposesConnectionMetadata(): void
    {
        self::assertSame(
            'testing',
            $this->connection->name()
        );

        self::assertSame(
            'sqlite',
            $this->connection->driver()
        );
    }

    public function testEstablishesConnectionLazily(): void
    {
        $connector = new RecordingConnector();

        $connection = new Connection(
            'lazy',
            'sqlite',
            $connector,
            []
        );

        self::assertFalse($connection->isConnected());
        self::assertSame(0, $connector->connections);

        $connection->scalar('SELECT 1');

        self::assertTrue($connection->isConnected());
        self::assertSame(1, $connector->connections);
    }

    public function testReusesPdoInstance(): void
    {
        self::assertSame(
            $this->connection->pdo(),
            $this->connection->pdo()
        );
    }

    public function testDisconnectsAndReconnects(): void
    {
        $connector = new RecordingConnector();

        $connection = new Connection(
            'reconnect',
            'sqlite',
            $connector,
            []
        );

        $first = $connection->pdo();

        $connection->disconnect();

        self::assertFalse(
            $connection->isConnected()
        );

        self::assertNotSame(
            $first,
            $connection->pdo()
        );

        self::assertSame(
            2,
            $connector->connections
        );
    }

    public function testInsertsRecord(): void
    {
        self::assertSame(
            1,
            $this->connection->execute(
                'INSERT INTO users (name, active)
                 VALUES (?, ?)',
                ['Example', true]
            )
        );
    }

    public function testReturnsLastInsertedIdentifier(): void
    {
        $this->insertUser();

        self::assertSame(
            '1',
            $this->connection->lastInsertId()
        );
    }

    public function testSelectsMultipleRows(): void
    {
        $this->insertUser('First');
        $this->insertUser('Second');

        self::assertSame(
            [
                ['name' => 'First'],
                ['name' => 'Second'],
            ],
            $this->connection->select(
                'SELECT name FROM users ORDER BY id'
            )
        );
    }

    public function testSelectReturnsEmptyList(): void
    {
        self::assertSame(
            [],
            $this->connection->select(
                'SELECT * FROM users'
            )
        );
    }

    public function testSelectsSingleRow(): void
    {
        $this->insertUser();

        self::assertSame(
            ['name' => 'Example'],
            $this->connection->selectOne(
                'SELECT name FROM users WHERE id = :id',
                ['id' => 1]
            )
        );
    }

    public function testSelectOneReturnsNull(): void
    {
        self::assertNull(
            $this->connection->selectOne(
                'SELECT * FROM users WHERE id = ?',
                [999]
            )
        );
    }

    public function testSelectsScalarValue(): void
    {
        $this->insertUser();
        $this->insertUser();

        self::assertSame(
            2,
            $this->connection->scalar(
                'SELECT COUNT(*) FROM users'
            )
        );
    }

    public function testScalarReturnsNullForMissingRow(): void
    {
        self::assertNull(
            $this->connection->scalar(
                'SELECT name FROM users'
            )
        );
    }

    public function testScalarPreservesSqlNull(): void
    {
        $this->insertUser();

        self::assertNull(
            $this->connection->scalar(
                'SELECT email FROM users'
            )
        );
    }

    public function testUpdatesRecords(): void
    {
        $this->insertUser();

        self::assertSame(
            1,
            $this->connection->execute(
                'UPDATE users SET name = ? WHERE id = ?',
                ['Updated', 1]
            )
        );

        self::assertSame(
            'Updated',
            $this->connection->scalar(
                'SELECT name FROM users WHERE id = ?',
                [1]
            )
        );
    }

    public function testDeletesRecords(): void
    {
        $this->insertUser();

        self::assertSame(
            1,
            $this->connection->execute(
                'DELETE FROM users WHERE id = ?',
                [1]
            )
        );

        self::assertSame(
            0,
            $this->connection->scalar(
                'SELECT COUNT(*) FROM users'
            )
        );
    }

    public function testSupportsColonPrefixedBinding(): void
    {
        self::assertSame(
            'Example',
            $this->connection->scalar(
                'SELECT :name',
                [':name' => 'Example']
            )
        );
    }

    public function testSupportsNullBinding(): void
    {
        self::assertNull(
            $this->connection->scalar(
                'SELECT ?',
                [null]
            )
        );
    }

    public function testSupportsExplicitParameter(): void
    {
        self::assertSame(
            42,
            $this->connection->scalar(
                'SELECT ?',
                [new Parameter(42, PDO::PARAM_INT)]
            )
        );
    }

    public function testPreservesBinaryBinding(): void
    {
        $binary = "ABC\x00\xFFDEF";

        self::assertSame(
            $binary,
            $this->connection->scalar(
                'SELECT ?',
                [Parameter::binary($binary)]
            )
        );
    }

    public function testTreatsBoundTextAsData(): void
    {
        $name = "Example ' quoted value";

        $this->insertUser($name);

        self::assertSame(
            $name,
            $this->connection->scalar(
                'SELECT name FROM users WHERE name = ?',
                [$name]
            )
        );
    }

    public function testRejectsEmptyStatement(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->connection->execute(' ');
    }

    public function testRejectsMixedBindings(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->connection->select(
            'SELECT ?, :name',
            [
                42,
                'name' => 'Example',
            ]
        );
    }

    public function testRejectsDuplicateNormalizedBindings(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->connection->select(
            'SELECT :id',
            [
                'id' => 1,
                ':id' => 2,
            ]
        );
    }

    public function testWrapsPdoQueryException(): void
    {
        try {
            $this->connection->select(
                'SELECT * FROM missing_table'
            );

            self::fail(
                'Invalid database query was accepted.'
            );
        } catch (QueryException $exception) {
            self::assertInstanceOf(
                PDOException::class,
                $exception->getPrevious()
            );

            self::assertStringNotContainsString(
                'missing_table',
                $exception->getMessage()
            );
        }
    }

    public function testEnforcesForeignKeys(): void
    {
        $this->connection->execute(
            'CREATE TABLE profiles (
                user_id INTEGER NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )'
        );

        $this->expectException(
            QueryException::class
        );

        $this->connection->execute(
            'INSERT INTO profiles (user_id) VALUES (?)',
            [999]
        );
    }

    public function testRejectsDisconnectDuringTransaction(): void
    {
        $this->connection->pdo()
            ->beginTransaction();

        $this->expectException(
            ConnectionException::class
        );

        $this->connection->disconnect();
    }
}
