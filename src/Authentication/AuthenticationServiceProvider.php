<?php

declare(strict_types=1);

namespace Careminate\Authentication;

use Careminate\Authentication\Contract\PasswordHasherInterface;
use Careminate\Authentication\Hashing\PasswordHasher;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;

final class AuthenticationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(PasswordHasher::class, static fn (ContainerInterface $container): PasswordHasher => new PasswordHasher());
        $container->alias(PasswordHasherInterface::class, PasswordHasher::class);
        $container->singleton(AuthenticationManager::class, static fn (ContainerInterface $container): AuthenticationManager => new AuthenticationManager());
        $container->alias('auth', AuthenticationManager::class);
    }
}
