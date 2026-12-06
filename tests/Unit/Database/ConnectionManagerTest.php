<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Exception\ConnectionException;
use PHPUnit\Framework\TestCase;

final class ConnectionManagerTest extends TestCase
{
    private Repository $config;

    private ConnectionManager $manager;

    protected function setUp(): void
    {
        $this->config = new Repository();

        $this->config->set('database', [
            'default' => 'testing',
            'connections' => [
                'testing' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
                'secondary' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        ]);

        $this->manager = new ConnectionManager(
            $this->config
        );
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    public function testImplementsManagerContract(): void
    {
        self::assertInstanceOf(
            ConnectionManagerInterface::class,
            $this->manager
        );
    }

    public function testResolvesDefaultConnection(): void
    {
        self::assertSame(
            'testing',
            $this->manager->connection()->name()
        );
    }

    public function testCachesConnection(): void
    {
        self::assertSame(
            $this->manager->connection('testing'),
            $this->manager->connection()
        );
    }

    public function testDoesNotConnectDuringResolution(): void
    {
        self::assertFalse(
            $this->manager->connection()->isConnected()
        );
    }

    public function testResolvesNamedConnection(): void
    {
        self::assertSame(
            'secondary',
            $this->manager
                ->connection('secondary')
                ->name()
        );
    }

    public function testIsolatesMemoryDatabases(): void
    {
        $first = $this->manager->connection('testing');

        $second = $this->manager->connection('secondary');

        $first->execute(
            'CREATE TABLE example (id INTEGER)'
        );

        self::assertSame(
            1,
            $first->scalar(
                'SELECT COUNT(*) FROM sqlite_master
                 WHERE name = ?',
                ['example']
            )
        );

        self::assertSame(
            0,
            $second->scalar(
                'SELECT COUNT(*) FROM sqlite_master
                 WHERE name = ?',
                ['example']
            )
        );
    }

    public function testDisconnectsNamedConnection(): void
    {
        $connection = $this->manager->connection();

        $connection->pdo();

        $this->manager->disconnect('testing');

        self::assertFalse(
            $connection->isConnected()
        );
    }

    public function testDisconnectsAllConnections(): void
    {
        $first = $this->manager->connection('testing');
        $second = $this->manager->connection('secondary');

        $first->pdo();
        $second->pdo();

        $this->manager->disconnectAll();

        self::assertFalse($first->isConnected());
        self::assertFalse($second->isConnected());
    }

    public function testRejectsUnknownConnection(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        $this->manager->connection('missing');
    }

    public function testRejectsUnsupportedDriver(): void
    {
        $this->config->set(
            'database.connections.testing.driver',
            'unsupported'
        );

        $this->expectException(
            ConnectionException::class
        );

        $this->manager->connection();
    }

    public function testRejectsInvalidConnectionName(): void
    {
        $this->expectException(
            ConnectionException::class
        );

        $this->manager->connection('../invalid');
    }
}
