<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\DatabaseServiceProvider;
use Careminate\Database\ORM\Event\Contract\ModelEventDispatcherInterface;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\ORMServiceProvider;
use Careminate\Database\ORM\Relationship\RelationLoader;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

final class ORMServiceProviderTest extends TestCase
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
            ]
        );

        $application->register(
            DatabaseServiceProvider::class
        );

        $application->register(
            ORMServiceProvider::class
        );

        return $application;
    }

    public function testRegistersHydrator(): void
    {
        self::assertInstanceOf(
            ModelHydrator::class,
            $this->application()
                ->container()
                ->get(ModelHydrator::class)
        );
    }

    public function testRegistersModelManager(): void
    {
        self::assertInstanceOf(
            ModelManager::class,
            $this->application()
                ->container()
                ->get(ModelManager::class)
        );
    }

    public function testRegistersManagerSingleton(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ModelManager::class),
            $container->get(ModelManager::class)
        );
    }

    public function testRegistersOrmAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ModelManager::class),
            $container->get('orm')
        );
    }

    public function testProviderDoesNotConnectToDatabase(): void
    {
        $application = $this->application();

        $application->boot();

        $container = $application->container();

        $container->make(ModelManager::class);

        $database = $container->make(
            ConnectionManagerInterface::class
        );

        self::assertFalse(
            $database->connection()->isConnected()
        );
    }


    public function testRegistersRelationLoader(): void
    {
        self::assertInstanceOf(
            RelationLoader::class,
            $this->application()
                ->container()
                ->get(RelationLoader::class)
        );
    }

    public function testRegistersRelationManager(): void
    {
        self::assertInstanceOf(
            RelationManager::class,
            $this->application()
                ->container()
                ->get(RelationManager::class)
        );
    }

    public function testRegistersRelationAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(RelationManager::class),
            $container->get('orm.relations')
        );
    }

    public function testSharesRelationManagerWithOrm(): void
    {
        $container = $this->application()
            ->container();

        $manager = $container->make(
            ModelManager::class
        );

        self::assertSame(
            $container->get(RelationManager::class),
            $manager->relations()
        );
    }

    public function testRegistersModelObserverRegistry(): void
    {
        self::assertInstanceOf(
            ModelObserverRegistry::class,
            $this->application()
                ->container()
                ->get(ModelObserverRegistry::class)
        );
    }

    public function testRegistersModelEventDispatcher(): void
    {
        self::assertInstanceOf(
            ModelEventDispatcher::class,
            $this->application()
                ->container()
                ->get(ModelEventDispatcher::class)
        );
    }

    public function testRegistersDispatcherInterfaceAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ModelEventDispatcher::class),
            $container->get(
                ModelEventDispatcherInterface::class
            )
        );
    }

    public function testRegistersEventAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ModelEventDispatcher::class),
            $container->get('orm.events')
        );
    }

    public function testRegistersObserverAlias(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(ModelObserverRegistry::class),
            $container->get('orm.observers')
        );
    }

    public function testSharesDispatcherAcrossOrmServices(): void
    {
        $container = $this->application()
            ->container();

        $models = $container->make(
            ModelManager::class
        );

        $hydrator = $container->make(
            ModelHydrator::class
        );

        self::assertSame(
            $models->events(),
            $hydrator->events()
        );

        self::assertSame(
            $container->get(ModelEventDispatcher::class),
            $models->events()
        );
    }
}
