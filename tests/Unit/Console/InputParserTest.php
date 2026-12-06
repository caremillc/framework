<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Console;

use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\Input\InputParser;
use PHPUnit\Framework\TestCase;

final class InputParserTest extends TestCase
{
    private InputParser $parser;

    protected function setUp(): void
    {
        $this->parser = new InputParser();
    }

    public function testDefaultsToListCommand(): void
    {
        $input = $this->parser->parse(
            ['careminate']
        );

        self::assertSame(
            'list',
            $input->command()
        );
    }

    public function testParsesCommandName(): void
    {
        $input = $this->parser->parse(
            ['careminate', 'route:list']
        );

        self::assertSame(
            'route:list',
            $input->command()
        );
    }

    public function testParsesPositionalArguments(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'help',
            'route:list',
        ]);

        self::assertSame(
            ['route:list'],
            $input->arguments()
        );

        self::assertSame(
            'route:list',
            $input->argument(0)
        );
    }

    public function testProvidesDefaultArgument(): void
    {
        $input = $this->parser->parse(
            ['careminate', 'example:greet']
        );

        self::assertSame(
            'Careminate',
            $input->argument(0, 'Careminate')
        );
    }

    public function testParsesNamedOption(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'route:list',
            '--method=GET',
        ]);

        self::assertSame(
            'GET',
            $input->option('method')
        );

        self::assertTrue(
            $input->hasOption('method')
        );
    }

    public function testParsesBooleanFlag(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'route:list',
            '--json',
        ]);

        self::assertTrue(
            $input->option('json')
        );
    }

    public function testPreservesEqualsInOptionValue(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'example',
            '--value=one=two',
        ]);

        self::assertSame(
            'one=two',
            $input->option('value')
        );
    }

    public function testPreservesEmptyOptionValue(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'example',
            '--value=',
        ]);

        self::assertSame(
            '',
            $input->option('value')
        );
    }

    public function testSupportsEndOfOptionsDelimiter(): void
    {
        $input = $this->parser->parse([
            'careminate',
            'example',
            '--json',
            '--',
            '--literal',
        ]);

        self::assertSame(
            ['--literal'],
            $input->arguments()
        );

        self::assertSame(
            ['json' => true],
            $input->options()
        );
    }

    public function testSupportsGlobalHelp(): void
    {
        $input = $this->parser->parse([
            'careminate',
            '--help',
        ]);

        self::assertSame(
            'help',
            $input->command()
        );
    }

    public function testRejectsDuplicateOptions(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->parser->parse([
            'careminate',
            'route:list',
            '--json',
            '--json',
        ]);
    }

    public function testRejectsShortOptions(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->parser->parse([
            'careminate',
            'route:list',
            '-j',
        ]);
    }

    public function testRejectsInvalidCommandName(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->parser->parse([
            'careminate',
            '../invalid',
        ]);
    }

    public function testRejectsInvalidOptionName(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->parser->parse([
            'careminate',
            'route:list',
            '--invalid_option',
        ]);
    }
}
