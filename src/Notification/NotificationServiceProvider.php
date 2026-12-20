<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Notification\Channel\ArrayChannel;
use Careminate\Notification\Channel\DatabaseChannel;
use Careminate\Notification\Channel\MailChannel;
use Careminate\Notification\Contract\NotificationDispatcherInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\Security\Communication\DeliveryThrottle;
use Psr\Container\ContainerInterface;

final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(NotificationRepository::class, static fn (ContainerInterface $c): NotificationRepository => new NotificationRepository($container->make(ConnectionManagerInterface::class)->connection()));
        $container->singleton(NotificationManager::class, static function (ContainerInterface $c) use ($container): NotificationManager {
            $names = self::channels($container->make(RepositoryInterface::class)->get('notifications.channels', ['array', 'database', 'mail']));
            $manager = new NotificationManager($names, new DeliveryThrottle($container->make(RateLimiterInterface::class)));
            foreach ($names as $name) {
                $manager->register($name, match ($name) {
                    'array' => new ArrayChannel(),
                    'database' => $container->make(DatabaseChannel::class),
                    'mail' => $container->make(MailChannel::class),
                    default => throw new NotificationException('Unknown configured channel.'),
                });
            }

            return $manager;
        });
        $container->singleton(NotificationDispatcher::class, static fn (ContainerInterface $c): NotificationDispatcher => new NotificationDispatcher($container->make(NotificationManager::class)));
        $container->alias(NotificationDispatcherInterface::class, NotificationDispatcher::class);
        $container->alias('notifications', NotificationDispatcher::class);
        $container->alias('notifications.manager', NotificationManager::class);
    }

    /** @return list<string> */
    private static function channels(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value) > 3) {
            throw new NotificationException('Invalid notification configuration.');
        }
        $names = [];
        foreach ($value as $name) {
            if (!is_string($name) || !in_array($name, ['array', 'database', 'mail'], true) || in_array($name, $names, true)) {
                throw new NotificationException('Invalid notification configuration.');
            }
            $names[] = $name;
        }

        return $names;
    }
}
