<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Console;

use Careminate\Console\Command\AboutCommand;
use Careminate\Console\CommandRegistry;
use Careminate\Console\Exception\ConsoleException;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Foundation\Application;
use Careminate\Tests\Fixtures\Console\ExampleCommand;
use PHPUnit\Framework\TestCase;

final class CommandRegistryTest extends TestCase
{
    private CommandRegistry $registry;

    protected function setUp(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $this->registry = new CommandRegistry(
            $application->container()
        );
    }

    public function testRegistersCommand(): void
    {
        $this->registry->register(
            ExampleCommand::class
        );

        self::assertTrue(
            $this->registry->has('example:greet')
        );

        self::assertSame(
            1,
            $this->registry->count()
        );
    }

    public function testReturnsCommandDefinition(): void
    {
        $this->registry->register(
            ExampleCommand::class
        );

        self::assertSame(
            ExampleCommand::class,
            $this->registry->definition(
                'example:greet'
            )
        );
    }

    public function testResolvesCommandThroughContainer(): void
    {
        $this->registry->register(
            ExampleCommand::class
        );

        self::assertInstanceOf(
            ExampleCommand::class,
            $this->registry->resolve(
                'example:greet'
            )
        );
    }

    public function testRejectsDuplicateCommand(): void
    {
        $this->registry->register(
            ExampleCommand::class
        );

        $this->expectException(
            ConsoleException::class
        );

        $this->registry->register(
            ExampleCommand::class
        );
    }

    public function testRejectsUnknownCommand(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->registry->resolve('missing');
    }

    public function testSortsCommandDefinitions(): void
    {
        $this->registry->register(
            ExampleCommand::class
        );

        $this->registry->register(
            AboutCommand::class
        );

        self::assertSame(
            ['about', 'example:greet'],
            array_keys(
                $this->registry->all()
            )
        );
    }
}
