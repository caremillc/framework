<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Security;

use Careminate\Deployment\DeploymentServiceProvider;
use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\EncryptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Mail\Address;
use Careminate\Mail\MailServiceProvider;
use Careminate\Mail\Queue\SendMailJob;
use Careminate\Notification\Contract\RecipientResolverInterface;
use Careminate\Notification\NotificationServiceProvider;
use Careminate\Notification\Queue\SendNotificationJob;
use Careminate\Notification\Recipient;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\QueueServiceProvider;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Session\SessionServiceProvider;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/** Real provider registrations with isolated config and deterministic in-memory limits. */
final class IsolatedSecurityApplication
{
    public static function create(): Application
    {
        $application = new Application(sys_get_temp_dir());
        $config = $application->config();
        $config->set('app', ['environment' => 'testing', 'debug' => false]);
        $config->set('mail', [
            'default' => 'array',
            'from' => ['address' => 'sender@example.invalid', 'name' => 'Careminate'],
            'mailers' => ['array' => ['driver' => 'array']],
        ]);
        $config->set('notifications', ['channels' => ['array', 'mail']]);
        $key = EncryptionKey::generate('integration');
        $config->set('encryption', ['active_id' => $key->id, 'key' => $key->export(), 'previous' => []]);
        $container = $application->container();
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(RateLimiterInterface::class, new RateLimiter(new ArrayStore(), static fn (): int => 120));
        $container->instance(RecipientResolverInterface::class, new class () implements RecipientResolverInterface {
            public function resolve(string $id): ?Recipient
            {
                return $id === 'account:1' ? new Recipient($id, new Address('recipient@example.invalid')) : null;
            }
        });

        $application->register(EncryptionServiceProvider::class);
        $application->register(SessionServiceProvider::class);
        $application->register(MailServiceProvider::class);
        $application->register(NotificationServiceProvider::class);
        $application->register(QueueServiceProvider::class);
        $application->register(DeploymentServiceProvider::class);
        $application->boot();

        $registry = $container->make(JobRegistry::class);
        $registry->register('mail.send', SendMailJob::class);
        $registry->register('notification.send', SendNotificationJob::class);

        return $application;
    }
}
