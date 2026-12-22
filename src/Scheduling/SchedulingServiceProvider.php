<?php

declare(strict_types=1);

namespace Careminate\Scheduling;

use Careminate\Foundation\ServiceProvider;
use Careminate\Scheduling\Contract\LockInterface;
use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Careminate\Scheduling\Contract\SchedulerInterface;
use Careminate\Scheduling\Exception\SchedulingException;
use Careminate\Scheduling\Lock\FileLock;
use Psr\Container\ContainerInterface;

final class SchedulingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $directory = $this->application()->basePath() . '/storage/scheduling';
        $container->singleton(Schedule::class, static fn (ContainerInterface $c): Schedule => new Schedule());
        $container->singleton(FileLock::class, static fn (ContainerInterface $c): FileLock => new FileLock($directory));
        $container->alias(LockInterface::class, FileLock::class);
        $container->singleton(Scheduler::class, static function (ContainerInterface $c) use ($container): Scheduler {
            $resolve = static function (string $class) use ($container): ScheduledTaskInterface {
                if (!class_exists($class) && !interface_exists($class)) {
                    throw new SchedulingException('Invalid scheduled task class.');
                }

                $task = $container->make($class);

                if (!$task instanceof ScheduledTaskInterface) {
                    throw new SchedulingException('Invalid scheduled task handler.');
                }

                return $task;
            };
            return new Scheduler($container->make(Schedule::class), $container->make(LockInterface::class), $resolve);
        });
        $container->alias(SchedulerInterface::class, Scheduler::class);
        $container->alias('scheduler', Scheduler::class);
    }
}
