<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Foundation\ServiceProvider;
use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\Handler\NativeSessionHandler;
use Psr\Container\ContainerInterface;

final class SessionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(SessionOptions::class, static fn (ContainerInterface $c): SessionOptions => new SessionOptions());
        $container->singleton(SessionStoreInterface::class, static fn (ContainerInterface $c): NativeSessionHandler => new NativeSessionHandler(self::options($c)));
        $container->singleton(SessionManager::class, static fn (ContainerInterface $c): SessionManager => new SessionManager(self::store($c), self::options($c)));
        $container->alias('session.manager', SessionManager::class);
    }
    private static function options(ContainerInterface $c): SessionOptions
    {
        $value = $c->get(SessionOptions::class);
        if (!$value instanceof SessionOptions) {
            throw new \LogicException('Invalid session options.');
        } return $value;
    }
    private static function store(ContainerInterface $c): SessionStoreInterface
    {
        $value = $c->get(SessionStoreInterface::class);
        if (!$value instanceof SessionStoreInterface) {
            throw new \LogicException('Invalid session store.');
        } return $value;
    }
}
