<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Testing;

use Careminate\Mail\Address;
use Careminate\Mail\Message;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRegistry;
use Careminate\Testing\Fake\FakeEventDispatcher;
use Careminate\Testing\Fake\FakeMailer;
use Careminate\Testing\Fake\FakeQueue;
use Careminate\Tests\Fixtures\Queue\TestJob;
use PHPUnit\Framework\TestCase;

final class FakesTest extends TestCase
{
    public function testEvents(): void
    {
        $fake = new FakeEventDispatcher();
        $event = new \stdClass();
        self::assertSame($event, $fake->dispatch($event));
        self::assertSame([$event], $fake->events());
        $fake->clear();
        self::assertSame([], $fake->events());
    }
    public function testMail(): void
    {
        $fake = new FakeMailer();
        $message = new Message(new Address('a@example.invalid'), [new Address('b@example.invalid')], 'Test', 'Body');
        $fake->send($message);
        self::assertSame([$message], $fake->messages());
        $fake->clear();
        self::assertSame([], $fake->messages());
    }
    public function testQueue(): void
    {
        $registry = new JobRegistry();
        $registry->register('test.job', TestJob::class);
        $fake = new FakeQueue(new JobFactory($registry));
        $id = $fake->dispatch('test.job', ['value' => 1], 15);
        self::assertSame($id, $fake->jobs()[0]['job']->id);
        self::assertSame(['value' => 1], $fake->jobs()[0]['job']->payload());
        self::assertSame(15, $fake->jobs()[0]['delay']);
        $fake->clear();
        self::assertSame([], $fake->jobs());
    }
}
