<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Database\Connector\MySqlConnector;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Exception\ConnectionException;
use PDO;
use PHPUnit\Framework\TestCase;

final class ConnectorTest extends TestCase
{
    public function testCreatesSqliteConnection(): void
    {
        $pdo = new SqliteConnector()->connect([
            'database' => ':memory:',
        ]);

        self::assertSame(
            'sqlite',
            $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
        );
    }

    public function testConfiguresExceptionMode(): void
    {
        $pdo = new SqliteConnector()->connect([
            'database' => ':memory:',
        ]);

        self::assertSame(
            PDO::ERRMODE_EXCEPTION,
            $pdo->getAttribute(PDO::ATTR_ERRMODE)
        );
    }

    public function testConfiguresAssociativeFetchMode(): void
    {
        $pdo = new SqliteConnector()->connect([
            'database' => ':memory:',
        ]);

        self::assertSame(
            PDO::FETCH_ASSOC,
            $pdo->getAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE
            )
        );
    }

    public function testRejectsMissingSqliteDatabase(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new SqliteConnector()->connect([]);
    }

    public function testRejectsRelativeSqlitePath(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new SqliteConnector()->connect([
            'database' => 'relative/database.sqlite',
        ]);
    }

    public function testRejectsInvalidMySqlHost(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new MySqlConnector()->connect([
            'host' => 'invalid;host=example',
            'database' => 'caremi',
            'username' => 'caremi',
        ]);
    }

    public function testRejectsInvalidMySqlPort(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new MySqlConnector()->connect([
            'port' => 65536,
            'database' => 'caremi',
            'username' => 'caremi',
        ]);
    }

    public function testRejectsInvalidMySqlDatabaseName(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new MySqlConnector()->connect([
            'database' => 'invalid;dbname=example',
            'username' => 'caremi',
        ]);
    }

    public function testRejectsMissingMySqlUsername(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        new MySqlConnector()->connect([
            'database' => 'caremi',
        ]);
    }
}
