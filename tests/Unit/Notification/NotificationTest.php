<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Notification;

use Careminate\Notification\Channel\ArrayChannel;
use Careminate\Notification\Contract\RecipientResolverInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationDispatcher;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Queue\SendNotificationJob;
use Careminate\Notification\Recipient;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Security\Communication\DeliveryThrottle;
use PHPUnit\Framework\TestCase;

final class NotificationHardeningTest extends TestCase
{
    public function testDisabledChannelCannotBeRegistered(): void
    {
        $manager = new NotificationManager(['array']);
        $this->expectException(NotificationException::class);
        $manager->register('mail', new ArrayChannel());
    }

    public function testNotificationLimitEnforcedByManager(): void
    {
        $manager = new NotificationManager(['array'], new DeliveryThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 120), new RateLimit(10, 60), new RateLimit(1, 60)));
        $channel = new ArrayChannel();
        $manager->register('array', $channel);
        $dispatcher = new NotificationDispatcher($manager);
        $recipient = new Recipient('account:1');
        $notification = new Notification('Report', 'Ready');
        self::assertTrue($dispatcher->send($recipient, $notification, ['array'])['array']->successful);
        self::assertFalse($dispatcher->send($recipient, $notification, ['array'])['array']->successful);
        self::assertCount(1, $channel->messages());
    }

    public function testValidQueuedDeliveryUsesResolvedRecipient(): void
    {
        $manager = new NotificationManager(['array']);
        $channel = new ArrayChannel();
        $manager->register('array', $channel);
        $resolver = $this->createMock(RecipientResolverInterface::class);
        $resolver->expects(self::once())->method('resolve')->with('account:1')->willReturn(new Recipient('account:1'));
        $job = new SendNotificationJob($resolver, $manager);
        $job->handle(['recipient' => 'account:1', 'id' => str_repeat('a', 32), 'subject' => 'Title', 'body' => 'Body', 'channel' => 'array']);
        self::assertCount(1, $channel->messages());
        self::assertSame(str_repeat('a', 32), $channel->messages()[0]['notification']->identifier());
    }

    public function testUnexpectedQueueFieldRejectedBeforeResolver(): void
    {
        $resolver = $this->createMock(RecipientResolverInterface::class);
        $resolver->expects(self::never())->method('resolve');
        $job = new SendNotificationJob($resolver, new NotificationManager());
        $this->expectException(NotificationException::class);
        $job->handle(['recipient' => 'account:1', 'id' => str_repeat('a', 32), 'subject' => 'Title', 'body' => 'Body', 'channel' => 'array', 'email' => 'untrusted@example.invalid']);
    }
}
