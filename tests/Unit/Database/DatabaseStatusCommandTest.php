<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Config\Repository;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\Input\Input;
use Careminate\Database\Command\DatabaseStatusCommand;
use Careminate\Database\ConnectionManager;
use Careminate\Tests\Fixtures\Console\BufferedOutput;
use PHPUnit\Framework\TestCase;

final class DatabaseStatusCommandTest extends TestCase
{
    private DatabaseStatusCommand $command;

    private BufferedOutput $output;

    protected function setUp(): void
    {
        $config = new Repository();

        $config->set('database', [
            'default' => 'testing',
            'connections' => [
                'testing' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        ]);

        $this->command = new DatabaseStatusCommand(
            new ConnectionManager($config)
        );

        $this->output = new BufferedOutput();
    }

    public function testReportsSuccessfulConnection(): void
    {
        self::assertSame(
            0,
            $this->command->execute(
                new Input('db:status'),
                $this->output
            )
        );

        self::assertStringContainsString(
            'Status: connected',
            $this->output->stdout()
        );
    }

    public function testProducesJsonStatus(): void
    {
        self::assertSame(
            0,
            $this->command->execute(
                new Input(
                    'db:status',
                    [],
                    ['json' => true]
                ),
                $this->output
            )
        );

        self::assertJsonStringEqualsJsonString(
            '{"connection":"testing","driver":"sqlite","connected":true}',
            $this->output->stdout()
        );
    }

    public function testReportsUnavailableConnection(): void
    {
        self::assertSame(
            1,
            $this->command->execute(
                new Input(
                    'db:status',
                    [],
                    ['connection' => 'missing']
                ),
                $this->output
            )
        );

        self::assertStringContainsString(
            'Status: unavailable',
            $this->output->stdout()
        );
    }

    public function testRejectsInvalidConnectionOption(): void
    {
        $this->expectException(
            InvalidInputException::class
        );

        $this->command->execute(
            new Input(
                'db:status',
                [],
                ['connection' => true]
            ),
            $this->output
        );
    }
}
