<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Event;

use Careminate\Container\Container;
use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\ORM\Event\Exception\ModelEventCancelledException;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
use Careminate\Tests\Fixtures\Database\ORM\Event\RecordingObserver;
use Careminate\Tests\Fixtures\Database\ORM\Role;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ModelEventDispatcherTest extends TestCase
{
    private ModelObserverRegistry $registry;

    private ModelEventDispatcher $dispatcher;

    private RecordingObserver $observer;

    private ModelEvent $event;

    protected function setUp(): void
    {
        $this->registry = new ModelObserverRegistry();

        $this->dispatcher = new ModelEventDispatcher(
            $this->registry
        );

        $this->observer = new RecordingObserver();

        $this->registry->observe(
            User::class,
            $this->observer
        );

        $this->event = ModelEvent::capture(
            ModelEventType::Saving,
            new User(),
            new Connection(
                'testing',
                'sqlite',
                new SqliteConnector(),
                ['database' => ':memory:']
            )
        );
    }

    public function testDispatchesRegisteredObserver(): void
    {
        $this->dispatcher->dispatch($this->event);

        self::assertSame(
            ['saving'],
            $this->observer->types()
        );
    }

    public function testIgnoresDuplicateRegistration(): void
    {
        $this->registry->observe(
            User::class,
            $this->observer
        );

        $this->dispatcher->dispatch($this->event);

        self::assertCount(
            1,
            $this->observer->events()
        );
    }

    public function testUsesExactModelRegistration(): void
    {
        $other = new RecordingObserver();

        $this->registry->observe(
            Role::class,
            $other
        );

        $this->dispatcher->dispatch($this->event);

        self::assertSame([], $other->types());
    }

    public function testForgetsModelObservers(): void
    {
        $this->registry->forget(User::class);

        $this->dispatcher->dispatch($this->event);

        self::assertSame(
            [],
            $this->observer->types()
        );
    }

    public function testClearsRegistry(): void
    {
        $this->registry->clear();

        $this->dispatcher->dispatch($this->event);

        self::assertSame(
            [],
            $this->observer->types()
        );
    }

    public function testStopsDispatchAfterCancellation(): void
    {
        $second = new RecordingObserver();

        $this->registry->observe(
            User::class,
            $second
        );

        $this->observer->cancelOn =
            ModelEventType::Saving;

        try {
            $this->dispatcher->dispatch($this->event);

            self::fail('Cancellation was ignored.');
        } catch (ModelEventCancelledException $exception) {
            self::assertSame(
                ModelEventType::Saving,
                $exception->event
            );

            self::assertSame(
                ['saving'],
                $this->observer->types()
            );

            self::assertSame([], $second->types());
        }
    }

    public function testSuppressesEvents(): void
    {
        $this->dispatcher->withoutEvents(
            function (): void {
                $this->dispatcher->dispatch(
                    $this->event
                );
            }
        );

        self::assertSame(
            [],
            $this->observer->types()
        );

        self::assertFalse(
            $this->dispatcher->isSuppressed()
        );
    }

    public function testSupportsNestedSuppression(): void
    {
        $this->dispatcher->withoutEvents(
            function (): void {
                $this->dispatcher->withoutEvents(
                    function (): void {
                        $this->dispatcher->dispatch(
                            $this->event
                        );
                    }
                );

                self::assertTrue(
                    $this->dispatcher->isSuppressed()
                );

                $this->dispatcher->dispatch(
                    $this->event
                );
            }
        );

        $this->dispatcher->dispatch($this->event);

        self::assertSame(
            ['saving'],
            $this->observer->types()
        );
    }

    public function testRestoresSuppressionAfterException(): void
    {
        try {
            $this->dispatcher->withoutEvents(
                static function (): never {
                    throw new RuntimeException(
                        'Expected failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Expected failure.',
                $exception->getMessage()
            );
        }

        self::assertFalse(
            $this->dispatcher->isSuppressed()
        );
    }

    public function testResolvesObserverThroughContainer(): void
    {
        $container = new Container();

        $container->instance(
            RecordingObserver::class,
            $this->observer
        );

        $registry = new ModelObserverRegistry(
            $container
        );

        $registry->observe(
            User::class,
            RecordingObserver::class
        );

        $dispatcher = new ModelEventDispatcher(
            $registry
        );

        $dispatcher->dispatch($this->event);

        self::assertSame(
            ['saving'],
            $this->observer->types()
        );
    }

    public function testRejectsClassResolutionWithoutContainer(): void
    {
        $registry = new ModelObserverRegistry();

        $registry->observe(
            User::class,
            RecordingObserver::class
        );

        $this->expectException(
            ModelEventException::class
        );

        new ModelEventDispatcher($registry)
            ->dispatch($this->event);
    }

    public function testRejectsRecursivePersistence(): void
    {
        $model = $this->event->model;

        $this->expectException(
            ModelEventException::class
        );

        $this->dispatcher->guard(
            $model,
            function () use ($model): void {
                $this->dispatcher->guard(
                    $model,
                    static function (): void {
                    }
                );
            }
        );
    }

    public function testRestoresGuardAfterException(): void
    {
        $model = $this->event->model;

        try {
            $this->dispatcher->guard(
                $model,
                static function (): never {
                    throw new RuntimeException(
                        'Expected failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Expected failure.',
                $exception->getMessage()
            );
        }

        $result = $this->dispatcher->guard(
            $model,
            fn (): bool =>
                $this->event->model === $model
        );

        self::assertTrue($result);
    }




}
