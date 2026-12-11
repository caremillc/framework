<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Event;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModelEventTest extends TestCase
{
    private function event(
        ModelEventType $type
    ): ModelEvent {
        $database = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $user = new User();

        $user->setAttribute('name', 'Example');

        return ModelEvent::capture(
            $type,
            $user,
            $database
        );
    }

    /**
     * @return iterable<string, array{ModelEventType}>
     */
    public static function cancellableEvents(): iterable
    {
        yield 'saving' => [ModelEventType::Saving];

        yield 'creating' => [ModelEventType::Creating];

        yield 'updating' => [ModelEventType::Updating];

        yield 'deleting' => [ModelEventType::Deleting];
    }

    #[DataProvider('cancellableEvents')]
    public function testCancelsPrePersistenceEvent(
        ModelEventType $type
    ): void {
        $event = $this->event($type);

        self::assertFalse($event->isCancelled());

        $event->cancel();

        self::assertTrue($event->isCancelled());
    }

    /**
     * @return iterable<string, array{ModelEventType}>
     */
    public static function nonCancellableEvents(): iterable
    {
        yield 'saved' => [ModelEventType::Saved];

        yield 'created' => [ModelEventType::Created];

        yield 'updated' => [ModelEventType::Updated];

        yield 'deleted' => [ModelEventType::Deleted];

        yield 'retrieved' => [ModelEventType::Retrieved];
    }

    #[DataProvider('nonCancellableEvents')]
    public function testRejectsCancellation(
        ModelEventType $type
    ): void {
        $event = $this->event($type);

        $this->expectException(
            ModelEventException::class
        );

        $event->cancel();
    }

    public function testCapturesDirtyAttributes(): void
    {
        $event = $this->event(
            ModelEventType::Saving
        );

        self::assertSame(
            ['name' => 'Example'],
            $event->dirty()
        );

        self::assertSame(
            [],
            $event->original()
        );
    }

    public function testSnapshotSurvivesModelMutation(): void
    {
        $event = $this->event(
            ModelEventType::Saving
        );

        $event->model->setAttribute(
            'name',
            'Changed'
        );

        self::assertSame(
            ['name' => 'Example'],
            $event->dirty()
        );

        self::assertSame(
            'Changed',
            $event->model->getAttribute('name')
        );
    }

    public function testCapturingEventDoesNotConnect(): void
    {
        $event = $this->event(
            ModelEventType::Creating
        );

        self::assertFalse(
            $event->connection->isConnected()
        );
    }
}
