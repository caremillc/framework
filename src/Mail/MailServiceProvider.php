<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Mail\Contract\MailerInterface;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\Security\Communication\DeliveryThrottle;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

final class MailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(MailManager::class, static fn (ContainerInterface $c): MailManager => new MailManager($container->make(RepositoryInterface::class), $container->make(LoggerInterface::class), new DeliveryThrottle($container->make(RateLimiterInterface::class))));
        $container->singleton(MailerInterface::class, static fn (ContainerInterface $c): MailerInterface => $container->make(MailManager::class)->mailer());
        $container->alias('mail', MailerInterface::class);
        $container->alias('mail.manager', MailManager::class);
    }
}
