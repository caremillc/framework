<?php

declare(strict_types=1);

namespace Careminate\Health;

use Careminate\Foundation\ServiceProvider;
use Careminate\Health\Check\CacheCheck;
use Careminate\Health\Check\DatabaseCheck;
use Careminate\Health\Check\EnvironmentCheck;
use Careminate\Health\Check\FilesystemCheck;
use Careminate\Health\Check\QueueCheck;
use Careminate\Health\Contract\HealthManagerInterface;
use Psr\Container\ContainerInterface;

final class HealthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $path = $this->application()->basePath() . '/storage';
        $container->singleton(HealthManager::class, static function (ContainerInterface $c) use ($container, $path): HealthManager {
            $manager = new HealthManager();
            $manager->register('environment', static fn (): EnvironmentCheck => new EnvironmentCheck(['pdo', 'intl', 'sodium', 'openssl']));
            $manager->register('storage', static fn (): FilesystemCheck => new FilesystemCheck($path));
            $manager->register('database', static fn (): DatabaseCheck => $container->make(DatabaseCheck::class));
            $manager->register('cache', static fn (): CacheCheck => $container->make(CacheCheck::class), false);
            $manager->register('queue', static fn (): QueueCheck => new QueueCheck($container->make(\Careminate\Database\Contract\ConnectionManagerInterface::class)), false);
            return $manager;
        });
        $container->alias(HealthManagerInterface::class, HealthManager::class);
        $container->alias('health', HealthManager::class);
    }
}
