<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Event;

use Careminate\Event\Contract\EventSubscriberInterface;
use Careminate\Event\EventDispatcher;
use Careminate\Event\ListenerDefinition;
use Careminate\Event\ListenerProvider;
use Careminate\Event\ListenerRegistry;
use Careminate\Event\StoppableEvent;
use Careminate\Tests\Fixtures\Event\ExampleEvent;
use Careminate\Tests\Fixtures\Event\ExampleListener;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EventDispatcherTest extends TestCase
{
    private ListenerRegistry $registry;
    private EventDispatcher $dispatcher;
    private int $resolutions = 0;

    protected function setUp(): void
    {
        $this->registry = new ListenerRegistry();
        $this->dispatcher = new EventDispatcher(new ListenerProvider($this->registry, function (string $class): object {
            ++$this->resolutions;
            return new ExampleListener();
        }));
    }

    public function testOriginalObject(): void
    {
        $event = new ExampleEvent();
        self::assertSame($event, $this->dispatcher->dispatch($event));
    }

    public function testPriorityAndStableOrder(): void
    {
        $this->registry->listen(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->trace[] = 'low';
        }, -1);
        $this->registry->listen(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->trace[] = 'first';
        }, 10);
        $this->registry->listen(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->trace[] = 'second';
        }, 10);
        self::assertSame(['first', 'second', 'low'], $this->dispatcher->dispatch(new ExampleEvent())->trace);
    }

    public function testParentAndInterface(): void
    {
        $this->registry->listen(StoppableEvent::class, static function (ExampleEvent $e): void {
            $e->trace[] = 'parent';
        });
        $this->registry->listen(\Psr\EventDispatcher\StoppableEventInterface::class, static function (ExampleEvent $e): void {
            $e->trace[] = 'interface';
        });
        self::assertSame(['parent', 'interface'], $this->dispatcher->dispatch(new ExampleEvent())->trace);
    }

    public function testClassResolution(): void
    {
        $this->registry->listen(ExampleEvent::class, ExampleListener::class);
        self::assertSame(0, $this->resolutions);
        self::assertSame(['class'], $this->dispatcher->dispatch(new ExampleEvent())->trace);
        self::assertSame(1, $this->resolutions);
    }

    public function testStopSkipsResolution(): void
    {
        $this->registry->listen(ExampleEvent::class, static function (ExampleEvent $e): void {
            $e->stopPropagation();
        }, 10);
        $this->registry->listen(ExampleEvent::class, ExampleListener::class);
        $event = $this->dispatcher->dispatch(new ExampleEvent());
        self::assertTrue($event->isPropagationStopped());
        self::assertSame(0, $this->resolutions);
    }

    public function testAlreadyStopped(): void
    {
        $this->registry->listen(ExampleEvent::class, ExampleListener::class);
        $event = new ExampleEvent();
        $event->stopPropagation();
        self::assertSame($event, $this->dispatcher->dispatch($event));
        self::assertSame(0, $this->resolutions);
    }

    public function testExceptionPropagates(): void
    {
        $error = new RuntimeException('listener failed');
        $this->registry->listen(ExampleEvent::class, static function () use ($error): never {
            throw $error;
        }, 10);
        $this->registry->listen(ExampleEvent::class, ExampleListener::class);
        try {
            $this->dispatcher->dispatch(new ExampleEvent());
            self::fail('Expected listener exception.');
        } catch (RuntimeException $caught) {
            self::assertSame($error, $caught);
            self::assertSame(0, $this->resolutions);
        }
    }

    public function testSubscriber(): void
    {
        $this->registry->subscribe(new class () implements EventSubscriberInterface {
            public function listeners(): array
            {
                return [new ListenerDefinition(ExampleEvent::class, ExampleListener::class)];
            }
        });
        self::assertSame(['class'], $this->dispatcher->dispatch(new ExampleEvent())->trace);
    }

    public function testUnrelatedEvent(): void
    {
        $this->registry->listen(ExampleEvent::class, ExampleListener::class);
        $event = new \stdClass();
        self::assertSame($event, $this->dispatcher->dispatch($event));
        self::assertSame(0, $this->resolutions);
    }

    public function testInvalidListener(): void
    {
        $this->expectException(\Careminate\Event\Exception\EventException::class);
        $this->registry->listen(ExampleEvent::class, \stdClass::class);
    }
}
