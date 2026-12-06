<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Console;

use Careminate\Console\Command\AboutCommand;
use Careminate\Console\Command\HelpCommand;
use Careminate\Console\Command\ListCommand;
use Careminate\Console\Command\RouteListCommand;
use Careminate\Console\CommandRegistry;
use Careminate\Console\ConsoleApplication;
use Careminate\Console\ConsoleKernel;
use Careminate\Console\Input\InputParser;
use Careminate\Foundation\Application;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RoutingServiceProvider;
use Careminate\Tests\Fixtures\Console\BufferedOutput;
use Careminate\Tests\Fixtures\Console\ExampleCommand;
use Careminate\Tests\Fixtures\Exception\RecordingExceptionReporter;
use PHPUnit\Framework\TestCase;

final class ConsoleKernelTest extends TestCase
{
    private Application $application;

    private BufferedOutput $output;

    private RecordingExceptionReporter $reporter;

    private ConsoleKernel $kernel;


    protected function setUp(): void
    {
        $this->application = new Application(
            dirname(__DIR__, 3)
        );

        $this->application->config()->set(
            'app.name',
            'Careminate'
        );

        $this->application->register(
            RoutingServiceProvider::class
        );

        $container = $this->application->container();

        $router = $container->make(
            RouterInterface::class
        );

        $router->get(
            '/health',
            static fn (): string => 'Health',
            'health'
        );

        $router->post(
            '/users',
            static fn (): string => 'Created',
            'users.store'
        );

        $commands = new CommandRegistry(
            $container
        );

        /*
    |--------------------------------------------------------------------------
    | Register the shared command registry
    |--------------------------------------------------------------------------
    */

        $container->instance(
            CommandRegistry::class,
            $commands
        );

        /*
    |--------------------------------------------------------------------------
    | Register console commands
    |--------------------------------------------------------------------------
    */

        $commands->register(ListCommand::class);
        $commands->register(HelpCommand::class);
        $commands->register(AboutCommand::class);
        $commands->register(RouteListCommand::class);
        $commands->register(ExampleCommand::class);

        $this->output = new BufferedOutput();

        $this->reporter = new RecordingExceptionReporter();

        $this->kernel = new ConsoleKernel(
            $this->application,
            new InputParser(),
            new ConsoleApplication($commands),
            $this->reporter
        );
    }


    /**
     * @param list<string> $arguments
     */
    private function runCommand(
        array $arguments
    ): int {
        return $this->kernel->handle(
            ['careminate', ...$arguments],
            $this->output
        );
    }

    public function testBootsApplication(): void
    {
        self::assertFalse(
            $this->application->isBooted()
        );

        self::assertSame(
            0,
            $this->runCommand(['about'])
        );

        self::assertTrue(
            $this->application->isBooted()
        );
    }

    public function testListsCommandsByDefault(): void
    {
        self::assertSame(
            0,
            $this->runCommand([])
        );

        self::assertStringContainsString(
            'route:list',
            $this->output->stdout()
        );

        self::assertStringContainsString(
            'example:greet',
            $this->output->stdout()
        );
    }

    public function testDisplaysGeneralHelp(): void
    {
        self::assertSame(
            0,
            $this->runCommand(['help'])
        );

        self::assertStringContainsString(
            'Usage:',
            $this->output->stdout()
        );
    }

    public function testDisplaysCommandHelp(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'help',
                'route:list',
            ])
        );

        self::assertStringContainsString(
            '--method=GET',
            $this->output->stdout()
        );
    }

    public function testHandlesCommandHelpFlag(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'route:list',
                '--help',
            ])
        );

        self::assertStringContainsString(
            'Usage:',
            $this->output->stdout()
        );

        self::assertStringNotContainsString(
            'Total routes:',
            $this->output->stdout()
        );
    }

    public function testDisplaysApplicationInformation(): void
    {
        self::assertSame(
            0,
            $this->runCommand(['about'])
        );

        self::assertStringContainsString(
            'Application: Careminate',
            $this->output->stdout()
        );

        self::assertStringContainsString(
            'PHP: ' . PHP_VERSION,
            $this->output->stdout()
        );
    }

    public function testListsRegisteredRoutes(): void
    {
        self::assertSame(
            0,
            $this->runCommand(['route:list'])
        );

        self::assertStringContainsString(
            '/health',
            $this->output->stdout()
        );

        self::assertStringContainsString(
            '/users',
            $this->output->stdout()
        );
    }

    public function testFiltersRoutesByMethod(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'route:list',
                '--method=GET',
            ])
        );

        self::assertStringContainsString(
            '/health',
            $this->output->stdout()
        );

        self::assertStringNotContainsString(
            '/users',
            $this->output->stdout()
        );
    }

    public function testFiltersRoutesByName(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'route:list',
                '--name=users.',
            ])
        );

        self::assertStringContainsString(
            'users.store',
            $this->output->stdout()
        );

        self::assertStringNotContainsString(
            '/health',
            $this->output->stdout()
        );
    }

    public function testProducesStructuredJson(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'route:list',
                '--json',
            ])
        );

        self::assertJsonStringEqualsJsonString(
            json_encode(
                [
                    [
                        'methods' => ['GET'],
                        'path' => '/health',
                        'name' => 'health',
                        'handler' => 'Closure',
                        'middleware' => [],
                    ],
                    [
                        'methods' => ['POST'],
                        'path' => '/users',
                        'name' => 'users.store',
                        'handler' => 'Closure',
                        'middleware' => [],
                    ],
                ],
                JSON_THROW_ON_ERROR
            ),
            $this->output->stdout()
        );

        self::assertSame(
            '',
            $this->output->stderr()
        );
    }

    public function testExecutesApplicationCommand(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'example:greet',
                'Developer',
                '--uppercase',
            ])
        );

        self::assertSame(
            'HELLO, DEVELOPER' . PHP_EOL,
            $this->output->stdout()
        );
    }

    public function testInjectsCommandDependencies(): void
    {
        self::assertSame(
            0,
            $this->runCommand([
                'example:greet',
            ])
        );

        self::assertSame(
            'Hello, Careminate' . PHP_EOL,
            $this->output->stdout()
        );
    }

    public function testRejectsUnknownCommand(): void
    {
        self::assertSame(
            2,
            $this->runCommand(['unknown'])
        );

        self::assertStringContainsString(
            'Unknown console command',
            $this->output->stderr()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testRejectsUnknownOption(): void
    {
        self::assertSame(
            2,
            $this->runCommand([
                'route:list',
                '--unknown',
            ])
        );

        self::assertStringContainsString(
            'Unknown option',
            $this->output->stderr()
        );
    }

    public function testRejectsMissingOptionValue(): void
    {
        self::assertSame(
            2,
            $this->runCommand([
                'route:list',
                '--method',
            ])
        );

        self::assertStringContainsString(
            'requires a value',
            $this->output->stderr()
        );
    }

    public function testRejectsBooleanOptionWithValue(): void
    {
        self::assertSame(
            2,
            $this->runCommand([
                'route:list',
                '--json=true',
            ])
        );

        self::assertStringContainsString(
            'cannot accept a value',
            $this->output->stderr()
        );
    }

    public function testRejectsExcessiveArguments(): void
    {
        self::assertSame(
            2,
            $this->runCommand([
                'route:list',
                'unexpected',
            ])
        );
    }

    public function testReportsUnexpectedCommandFailure(): void
    {
        self::assertSame(
            1,
            $this->runCommand([
                'example:greet',
                '--fail',
            ])
        );

        self::assertSame(
            1,
            $this->reporter->count()
        );

        self::assertSame(
            '',
            $this->output->stdout()
        );

        self::assertSame(
            'Console command execution failed.'
                . PHP_EOL,
            $this->output->stderr()
        );
    }
}
