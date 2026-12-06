<?php

declare(strict_types=1);

namespace Careminate\Console;

use Careminate\Console\Command\AboutCommand;
use Careminate\Console\Command\HelpCommand;
use Careminate\Console\Command\ListCommand;
use Careminate\Console\Command\RouteListCommand;
use Careminate\Console\Contract\KernelInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Input\InputParser;
use Careminate\Console\Output\StreamOutput;
use Careminate\Container\Container;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Foundation\Application;
use Careminate\Foundation\ServiceProvider;
use LogicException;
use Psr\Container\ContainerInterface;

final class ConsoleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();

        $container->singleton(
            InputParser::class,
            static fn (
                ContainerInterface $container
            ): InputParser => new InputParser()
        );

        $container->singleton(
            StreamOutput::class,
            static fn (
                ContainerInterface $container
            ): StreamOutput => new StreamOutput()
        );

        $container->alias(
            OutputInterface::class,
            StreamOutput::class
        );

        $container->singleton(
            CommandRegistry::class,
            static function (
                ContainerInterface $container
            ): CommandRegistry {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid command registry container.'
                    );
                }

                $registry = new CommandRegistry(
                    $container
                );

                $registry->register(ListCommand::class);
                $registry->register(HelpCommand::class);
                $registry->register(AboutCommand::class);
                $registry->register(RouteListCommand::class);

                return $registry;
            }
        );

        $container->alias(
            'console.commands',
            CommandRegistry::class
        );

        $container->singleton(
            ConsoleApplication::class,
            static function (
                ContainerInterface $container
            ): ConsoleApplication {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid console application container.'
                    );
                }

                return new ConsoleApplication(
                    $container->make(
                        CommandRegistry::class
                    )
                );
            }
        );

        $container->singleton(
            ConsoleKernel::class,
            static function (
                ContainerInterface $container
            ): ConsoleKernel {
                if (!$container instanceof Container) {
                    throw new LogicException(
                        'Invalid console kernel container.'
                    );
                }

                return new ConsoleKernel(
                    $container->make(Application::class),
                    $container->make(InputParser::class),
                    $container->make(
                        ConsoleApplication::class
                    ),
                    $container->make(
                        ExceptionReporterInterface::class
                    )
                );
            }
        );

        $container->alias(
            KernelInterface::class,
            ConsoleKernel::class
        );

        $container->alias(
            'console.kernel',
            ConsoleKernel::class
        );
    }
}
