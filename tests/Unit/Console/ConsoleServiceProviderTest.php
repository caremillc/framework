<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Console;

use Careminate\Console\CommandRegistry;
use Careminate\Console\ConsoleKernel;
use Careminate\Console\ConsoleServiceProvider;
use Careminate\Console\Contract\KernelInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Output\StreamOutput;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Log\LogServiceProvider;
use Careminate\Routing\RoutingServiceProvider;
use Careminate\Tests\Fixtures\Console\BufferedOutput;
use PHPUnit\Framework\TestCase;

final class ConsoleServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->config()->set(
            'logging.default',
            'null'
        );

        $application->config()->set(
            'logging.channels.null',
            ['driver' => 'null']
        );

        $application->register(
            HttpServiceProvider::class
        );

        $application->register(
            RoutingServiceProvider::class
        );

        $application->register(
            LogServiceProvider::class
        );

        $application->register(
            ExceptionServiceProvider::class
        );

        $application->register(
            ConsoleServiceProvider::class
        );

        return $application;
    }

    public function testRegistersConsoleKernel(): void
    {
        self::assertInstanceOf(
            ConsoleKernel::class,
            $this->createApplication()
                ->container()
                ->get(KernelInterface::class)
        );
    }

    public function testKernelAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $kernel = $container->get(
            ConsoleKernel::class
        );

        self::assertSame(
            $kernel,
            $container->get(
                KernelInterface::class
            )
        );

        self::assertSame(
            $kernel,
            $container->get('console.kernel')
        );
    }

    public function testRegistersBuiltInCommands(): void
    {
        $registry = $this->createApplication()
            ->container()
            ->make(CommandRegistry::class);

        self::assertSame(
            ['about', 'help', 'list', 'route:list'],
            array_keys($registry->all())
        );
    }

    public function testRegistryAliasSharesInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(
                CommandRegistry::class
            ),
            $container->get('console.commands')
        );
    }

    public function testRegistersNativeOutput(): void
    {
        self::assertInstanceOf(
            StreamOutput::class,
            $this->createApplication()
                ->container()
                ->get(OutputInterface::class)
        );
    }

    public function testResolvedKernelExecutesCommand(): void
    {
        $application = $this->createApplication();

        $kernel = $application->container()
            ->make(KernelInterface::class);

        $output = new BufferedOutput();

        self::assertSame(
            0,
            $kernel->handle(
                ['careminate', 'list'],
                $output
            )
        );

        self::assertStringContainsString(
            'route:list',
            $output->stdout()
        );

        self::assertTrue(
            $application->isBooted()
        );
    }

    public function testKernelsAreApplicationScoped(): void
    {
        self::assertNotSame(
            $this->createApplication()
                ->container()
                ->make(KernelInterface::class),
            $this->createApplication()
                ->container()
                ->make(KernelInterface::class)
        );
    }
}
