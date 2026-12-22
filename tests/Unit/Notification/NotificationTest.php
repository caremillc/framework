<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Notification;

use Careminate\Notification\Channel\ArrayChannel;
use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationDispatcher;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Recipient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class NotificationTest extends TestCase
{
    public function testDelivery(): void
    {
        $manager = new NotificationManager();
        $channel = new ArrayChannel();
        $manager->register('array', $channel);
        $notification = new Notification('Title', 'Body');

        $results = (new NotificationDispatcher($manager))->send(new Recipient('account:1'), $notification, ['array']);

        self::assertTrue($results['array']->successful);
        $messages = $channel->messages();
        self::assertCount(1, $messages);
        self::assertSame($notification->identifier(), $messages[0]['notification']->identifier());
    }

    public function testFailureIsolation(): void
    {
        $manager = new NotificationManager();
        $manager->register('fail', new class () implements ChannelInterface {
            public function send(Recipient $recipient, Notification $notification): void
            {
                throw new RuntimeException('Synthetic channel failure.');
            }
        });
        $manager->register('array', new ArrayChannel());

        $results = (new NotificationDispatcher($manager))->send(new Recipient('account:1'), new Notification('Title', 'Body'), ['fail', 'array']);

        self::assertFalse($results['fail']->successful);
        self::assertTrue($results['array']->successful);
    }

    public function testUnknownChannelPreflight(): void
    {
        $manager = new NotificationManager();
        $channel = new ArrayChannel();
        $manager->register('array', $channel);

        $this->expectException(NotificationException::class);
        try {
            (new NotificationDispatcher($manager))->send(new Recipient('account:1'), new Notification('Title', 'Body'), ['array', 'missing']);
        } finally {
            self::assertSame([], $channel->messages());
        }
    }

    public function testInvalidRecipient(): void
    {
        $this->expectException(NotificationException::class);
        new Recipient('ACCOUNT:1');
    }

    public function testInvalidSubject(): void
    {
        $this->expectException(NotificationException::class);
        new Notification("a\nb", 'body');
    }

    public function testDuplicateChannel(): void
    {
        $manager = new NotificationManager();
        $manager->register('array', new ArrayChannel());
        $this->expectException(NotificationException::class);
        $manager->resolve(['array', 'array']);
    }
}
