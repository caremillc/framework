<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Database\Connection;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\DatabaseServiceProvider;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

final class DatabaseServiceProviderTest extends TestCase
{
    private function application(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->config()->set(
            'database',
            [
                'default' => 'testing',
                'connections' => [
                    'testing' => [
                        'driver' => 'sqlite',
                        'database' => ':memory:',
                    ],
                ],
            ]
        );

        $application->register(
            DatabaseServiceProvider::class
        );

        return $application;
    }

    public function testRegistersConnectionManager(): void
    {
        $container = $this->application()
            ->container();

        self::assertInstanceOf(
            ConnectionManager::class,
            $container->get(
                ConnectionManagerInterface::class
            )
        );
    }

    public function testRegistersDefaultConnection(): void
    {
        $container = $this->application()
            ->container();

        self::assertInstanceOf(
            Connection::class,
            $container->get(
                ConnectionInterface::class
            )
        );
    }

    public function testManagerAliasesShareInstance(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ConnectionManager::class),
            $container->get('db.manager')
        );
    }

    public function testConnectionAliasesShareInstance(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ConnectionInterface::class),
            $container->get('db')
        );
    }

    public function testDefaultConnectionMatchesManager(): void
    {
        $container = $this->application()
            ->container();

        $manager = $container->make(
            ConnectionManagerInterface::class
        );

        self::assertSame(
            $manager->connection(),
            $container->make(
                ConnectionInterface::class
            )
        );
    }

    public function testBootDoesNotEstablishConnection(): void
    {
        $application = $this->application();

        $application->boot();

        $connection = $application->container()
            ->make(ConnectionInterface::class);

        self::assertFalse(
            $connection->isConnected()
        );
    }

    public function testResolvedConnectionExecutesQuery(): void
    {
        $connection = $this->application()
            ->container()
            ->make(ConnectionInterface::class);

        self::assertSame(
            1,
            $connection->scalar('SELECT 1')
        );
    }
}
