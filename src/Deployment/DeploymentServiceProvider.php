<?php

declare(strict_types=1);

namespace Careminate\Deployment;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Check\ConfigurationCheck;
use Careminate\Deployment\Check\EnvironmentCheck;
use Careminate\Deployment\Check\HttpsConfigurationCheck;
use Careminate\Deployment\Check\PhpRuntimeCheck;
use Careminate\Deployment\Check\PlatformCheck;
use Careminate\Deployment\Check\PrivatePermissionsCheck;
use Careminate\Deployment\Check\PublicDirectoryCheck;
use Careminate\Deployment\Check\SessionCookieCheck;
use Careminate\Deployment\Check\StorageCheck;
use Careminate\Deployment\Contract\DeploymentManagerInterface;
use Careminate\Deployment\Exception\DeploymentException;
use Careminate\Foundation\ServiceProvider;
use Careminate\Session\SessionOptions;
use Psr\Container\ContainerInterface;

final class DeploymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $base = $this->application()->basePath();
        $container->singleton(MaintenanceMode::class, static fn (ContainerInterface $c): MaintenanceMode => new MaintenanceMode($base.'/storage/deployment'));
        $container->singleton(DeploymentManager::class, static function (ContainerInterface $c) use ($container, $base): DeploymentManager {
            $manager = new DeploymentManager();
            $manager->register('environment', static fn (): EnvironmentCheck => $container->make(EnvironmentCheck::class));
            $manager->register('configuration', static fn (): ConfigurationCheck => $container->make(ConfigurationCheck::class));
            $manager->register('platform', static fn (): PlatformCheck => new PlatformCheck());
            $manager->register('storage', static fn (): StorageCheck => new StorageCheck([$base.'/storage', $base.'/storage/deployment', $base.'/storage/logs']));
            $manager->register('php-runtime', static fn (): PhpRuntimeCheck => new PhpRuntimeCheck());
            $manager->register('https-configuration', static fn (): HttpsConfigurationCheck => $container->make(HttpsConfigurationCheck::class));
            $manager->register('session-cookie', static fn (): SessionCookieCheck => new SessionCookieCheck($container->make(SessionOptions::class)));
            $manager->register('public-directory', static fn (): PublicDirectoryCheck => new PublicDirectoryCheck($base));
            $manager->register('private-permissions', static function () use ($container, $base): PrivatePermissionsCheck {
                $config = $container->make(RepositoryInterface::class);
                $directories = [$base.'/storage', $base.'/storage/deployment', $base.'/storage/logs', $base.'/storage/rate-limits', $base.'/storage/scheduling', $base.'/storage/cache'];
                $uploads = $config->get('uploads.root');
                if ($uploads !== null) {
                    if (!is_string($uploads) || $uploads === '') {
                        throw new DeploymentException('Invalid private storage configuration.');
                    }
                    $directories[] = $uploads;
                }

                return new PrivatePermissionsCheck($base, $directories);
            });

            return $manager;
        });
        $container->alias(DeploymentManagerInterface::class, DeploymentManager::class);
        $container->alias('deployment', DeploymentManager::class);
    }
}
