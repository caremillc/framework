<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Queue;

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Driver\SyncDriver;
use Careminate\Queue\Exception\QueueException;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\JobRunner;
use Careminate\Queue\RetryPolicy;
use Careminate\Tests\Fixtures\Queue\TestJob;
use PHPUnit\Framework\TestCase;

final class QueueTest extends TestCase
{
    public function testSync(): void
    {
        $registry = new JobRegistry();

        $registry->register('example', TestJob::class);

        $handler = new TestJob();

        $driver = new SyncDriver(
            new JobFactory($registry),
            new JobRunner(
                $registry,
                static fn (string $class): JobInterface => $handler
            )
        );

        self::assertMatchesRegularExpression(
            '/\A[0-9a-f]{32}\z/',
            $driver->dispatch('example', ['value' => 42])
        );

        self::assertSame(
            ['value' => 42],
            $handler->payload
        );
    }

    public function testUnknownJob(): void
    {
        $this->expectException(QueueException::class);

        (new JobFactory(new JobRegistry()))
            ->make('missing', []);
    }

    public function testRejectsObjects(): void
    {
        $registry = new JobRegistry();

        $registry->register('example', TestJob::class);

        $this->expectException(QueueException::class);

        (new JobFactory($registry))->make(
            'example',
            ['object' => new \stdClass()]
        );
    }

    public function testInvalidPolicy(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        new RetryPolicy(0);
    }
}
