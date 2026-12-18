<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\Contract\QueueStoreInterface;
use Careminate\Queue\Driver\DatabaseDriver;
use Psr\Container\ContainerInterface;

final class QueueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $container->singleton(JobRegistry::class, static fn (ContainerInterface $c): JobRegistry => new JobRegistry());
        $container->singleton(JobRunner::class, static function (ContainerInterface $c) use ($container): JobRunner {
            /** @param class-string<JobInterface> $class */
            // $resolve = static fn(string $class): JobInterface => $container->make($class);
            $resolve = static function (
                string $class
            ) use ($container): JobInterface {
                if (
                    !class_exists($class)
                    && !interface_exists($class)
                ) {
                    throw new \InvalidArgumentException(
                        sprintf('Invalid job class "%s".', $class)
                    );
                }

                $job = $container->make($class);

                if (!$job instanceof JobInterface) {
                    throw new \UnexpectedValueException(
                        sprintf(
                            'Job "%s" must implement JobInterface.',
                            $class
                        )
                    );
                }

                return $job;
            };
            return new JobRunner($container->make(JobRegistry::class), $resolve);
        });
        $container->singleton(DatabaseStore::class, static fn (ContainerInterface $c): DatabaseStore => new DatabaseStore($container->make(ConnectionManagerInterface::class)->connection()));
        $container->alias(QueueStoreInterface::class, DatabaseStore::class);
        $container->singleton(DatabaseDriver::class, static fn (ContainerInterface $c): DatabaseDriver => new DatabaseDriver($container->make(JobFactory::class), $container->make(QueueStoreInterface::class)));
        $container->alias(QueueInterface::class, DatabaseDriver::class);
        $container->alias('queue', DatabaseDriver::class);


    }
}
