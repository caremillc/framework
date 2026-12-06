<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Migration;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\DatabaseServiceProvider;
use Careminate\Database\Migration\Command\MakeMigrationCommand;
use Careminate\Database\Migration\Command\MigrateCommand;
use Careminate\Database\Migration\Command\MigrateRollbackCommand;
use Careminate\Database\Migration\Command\MigrateStatusCommand;
use Careminate\Database\Migration\MigrationGenerator;
use Careminate\Database\Migration\MigrationLoader;
use Careminate\Database\Migration\MigrationLock;
use Careminate\Database\Migration\MigrationServiceProvider;
use Careminate\Database\Migration\Migrator;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

final class MigrationServiceProviderTest extends TestCase
{
    private function application(): Application
    {
        $application = new Application(
            dirname(__DIR__, 4)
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
                'migrations' => [
                    'path' => __DIR__,
                    'lock_path' => sys_get_temp_dir(),
                ],
            ]
        );

        $application->register(
            DatabaseServiceProvider::class
        );

        $application->register(
            MigrationServiceProvider::class
        );

        return $application;
    }

    public function testRegistersMigrationLoader(): void
    {
        self::assertInstanceOf(
            MigrationLoader::class,
            $this->application()
                ->container()
                ->get(MigrationLoader::class)
        );
    }

    public function testRegistersMigrationLock(): void
    {
        self::assertInstanceOf(
            MigrationLock::class,
            $this->application()
                ->container()
                ->get(MigrationLock::class)
        );
    }

    public function testRegistersMigrationGenerator(): void
    {
        self::assertInstanceOf(
            MigrationGenerator::class,
            $this->application()
                ->container()
                ->get(MigrationGenerator::class)
        );
    }

    public function testRegistersMigratorSingleton(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(Migrator::class),
            $container->get(Migrator::class)
        );
    }

    public function testRegistersMigratorAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(Migrator::class),
            $container->get('db.migrator')
        );
    }

    public function testResolvesMigrationCommands(): void
    {
        $container = $this->application()
            ->container();

        self::assertInstanceOf(
            MigrateCommand::class,
            $container->make(
                MigrateCommand::class
            )
        );

        self::assertInstanceOf(
            MigrateRollbackCommand::class,
            $container->make(
                MigrateRollbackCommand::class
            )
        );

        self::assertInstanceOf(
            MigrateStatusCommand::class,
            $container->make(
                MigrateStatusCommand::class
            )
        );

        self::assertInstanceOf(
            MakeMigrationCommand::class,
            $container->make(
                MakeMigrationCommand::class
            )
        );
    }

    public function testBootDoesNotConnectToDatabase(): void
    {
        $application = $this->application();

        $application->boot();

        $container = $application->container();

        $container->make(Migrator::class);

        $database = $container->make(
            ConnectionManagerInterface::class
        );

        self::assertFalse(
            $database->connection()->isConnected()
        );
    }
}
