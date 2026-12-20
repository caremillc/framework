<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security\Integration;

use Careminate\Deployment\Check\ConfigurationCheck;
use Careminate\Deployment\Contract\DeploymentManagerInterface;
use Careminate\Deployment\DeploymentManager;
use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Mail\Address;
use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\MailManager;
use Careminate\Mail\Message;
use Careminate\Mail\Queue\QueuedMailer;
use Careminate\Notification\Contract\NotificationDispatcherInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Queue\QueuedNotifier;
use Careminate\Notification\Recipient;
use Careminate\Queue\Driver\SyncDriver;
use Careminate\Queue\Exception\QueueException;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRunner;
use Careminate\Session\SessionOptions;
use Careminate\Tests\Fixtures\Security\IsolatedSecurityApplication;
use PHPUnit\Framework\TestCase;

final class ProviderIntegrationTest extends TestCase
{
    public function testConfiguredBindingsResolveAndKeyRingPasses(): void
    {
        $application = IsolatedSecurityApplication::create();
        $c = $application->container();
        self::assertSame($c->make(MailManager::class)->mailer(), $c->make(MailerInterface::class));
        self::assertInstanceOf(DeploymentManager::class, $c->make(DeploymentManagerInterface::class));
        self::assertTrue($c->make(SessionOptions::class)->secure);
        self::assertTrue((new ConfigurationCheck($application->config()))->check());
        $encrypter = $c->make(EncrypterInterface::class);
        self::assertSame('fixture', $encrypter->decrypt($encrypter->encrypt('fixture', 'integration'), 'integration'));
    }

    public function testEncryptionContextRemainsBoundAcrossProviderResolution(): void
    {
        $encrypter = IsolatedSecurityApplication::create()->container()->make(EncrypterInterface::class);
        $payload = $encrypter->encrypt('fixture', 'recipient:1');
        $this->expectException(DecryptionException::class);
        $encrypter->decrypt($payload, 'recipient:2');
    }

    public function testQueuedMailAndNotificationShareMailQuota(): void
    {
        $c = IsolatedSecurityApplication::create()->container();
        $queue = new SyncDriver($c->make(JobFactory::class), $c->make(JobRunner::class));
        $queued = new QueuedMailer($queue);
        $mail = $c->make(MailManager::class);
        $address = new Address('recipient@example.invalid');
        $message = $mail->builder()->to($address)->subject('Report')->text('Fixture')->build();
        // Ten outbound mail attempts are allowed per recipient in the fixed window.
        for ($i = 0; $i < 9; ++$i) {
            self::assertSame(32, strlen($queued->dispatch($message)));
        }
        $notifier = new QueuedNotifier($queue, $c->make(NotificationManager::class));
        $ids = $notifier->dispatch(new Recipient('account:1'), new Notification('Report', 'Fixture'), ['mail']);
        self::assertSame(32, strlen($ids['mail']));
        $result = $c->make(NotificationDispatcherInterface::class)->send(
            new Recipient('account:1', $address),
            new Notification('Report', 'Fixture'),
            ['mail'],
        );
        self::assertFalse($result['mail']->successful);
    }

    public function testQueueCannotOverrideConfiguredSender(): void
    {
        $c = IsolatedSecurityApplication::create()->container();
        $queue = new SyncDriver($c->make(JobFactory::class), $c->make(JobRunner::class));
        $this->expectException(MailException::class);
        (new QueuedMailer($queue))->dispatch(new Message(
            new Address('other@example.invalid'),
            [new Address('recipient@example.invalid')],
            'Report',
            'Fixture',
        ));
    }

    public function testQueuedMailUsesBackgroundPayloadLimit(): void
    {
        $c = IsolatedSecurityApplication::create()->container();
        $queue = new SyncDriver($c->make(JobFactory::class), $c->make(JobRunner::class));
        $message = $c->make(MailManager::class)->builder()
            ->to(new Address('recipient@example.invalid'))->subject('Report')->text(str_repeat('x', 65536))->build();
        $this->expectException(QueueException::class);
        (new QueuedMailer($queue))->dispatch($message);
    }

    public function testDisabledChannelCannotBeDispatchedViaQueue(): void
    {
        $c = IsolatedSecurityApplication::create()->container();
        $queue = new SyncDriver($c->make(JobFactory::class), $c->make(JobRunner::class));
        $this->expectException(NotificationException::class);
        $queue->dispatch('notification.send', [
            'recipient' => 'account:1', 'id' => str_repeat('a', 32),
            'subject' => 'Report', 'body' => 'Fixture', 'channel' => 'database',
        ]);
    }
}
