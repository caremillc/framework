<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Queue;

use Careminate\Queue\Contract\JobInterface;
use Careminate\Queue\Contract\QueueStoreInterface;
use Careminate\Queue\Exception\QueueException;
use Careminate\Queue\JobEnvelope;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobPayload;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\JobRunner;
use Careminate\Queue\RetryPolicy;
use Careminate\Queue\Worker;
use Careminate\Tests\Fixtures\Queue\TestJob;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class QueueHardeningTest extends TestCase
{
    private function registry(): JobRegistry
    {
        $registry = new JobRegistry();
        $registry->register('example', TestJob::class);
        return $registry;
    }

    public function testNonJobClassCannotBeRegistered(): void
    {
        $this->expectException(QueueException::class);
        new JobRegistry()->register('invalid', \stdClass::class);
    }

    public function testJsonPayloadRoundTrip(): void
    {
        $payload = ['value' => ['x' => 2.0, 'nested' => [true, null, 'example']]];
        self::assertSame($payload, new JobFactory($this->registry())->make('example', $payload)->payload());
    }

    public function testOversizedPersistedPayloadRejectedBeforeResolve(): void
    {
        $runner = new JobRunner($this->registry(), static function (string $class): JobInterface {
            throw new \LogicException('Invalid payload reached the resolver.');
        });
        $job = new JobEnvelope(str_repeat('a', 32), 'example', str_repeat('x', 65537), 1, new RetryPolicy());
        $this->expectException(QueueException::class);
        $runner->run($job);
    }

    public function testMalformedJsonRejected(): void
    {
        $this->expectException(QueueException::class);
        JobPayload::decode('{');
    }

    public function testNonEmptyRootListRejected(): void
    {
        $this->expectException(QueueException::class);
        JobPayload::decode('[1,2]');
    }

    public function testLegacyEmptyPayloadAccepted(): void
    {
        self::assertSame([], JobPayload::decode('[]'));
    }

    public function testNonFiniteNumberRejected(): void
    {
        $this->expectException(QueueException::class);
        JobPayload::encode(['value' => INF]);
    }

    public function testExcessiveNestingRejected(): void
    {
        $value = 'end';
        for ($i = 0; $i < 30; $i++) {
            $value = ['next' => $value];
        }
        $this->expectException(QueueException::class);
        JobPayload::encode(['nested' => $value]);
    }

    public function testExhaustedAttemptCountRejected(): void
    {
        $handler = new TestJob();
        $runner = new JobRunner($this->registry(), static fn (string $class): JobInterface => $handler);
        $job = new JobEnvelope(str_repeat('a', 32), 'example', '[]', 4, new RetryPolicy(3));
        $this->expectException(QueueException::class);
        $runner->run($job);
    }

    public function testIncorrectResolvedHandlerRejected(): void
    {
        $handler = new class () implements JobInterface {
            public function handle(array $payload): void
            {
                throw new \LogicException('Unexpected handler execution.');
            }
        };
        $runner = new JobRunner($this->registry(), static fn (string $class): JobInterface => $handler);
        $job = new JobFactory($this->registry())->make('example', []);
        $this->expectException(QueueException::class);
        $runner->run($job);
    }

    public function testWorkerReleasesFailedJobAndLogsFixedMessage(): void
    {
        $registry = new JobRegistry();
        $handler = new class () implements JobInterface {
            public function handle(array $payload): void
            {
                throw new \RuntimeException('private payload and exception information');
            }
        };
        $registry->register('failure', $handler::class);
        $job = new JobFactory($registry)->make('failure', ['secret' => 'example']);
        $store = $this->createMock(QueueStoreInterface::class);
        $store->expects(self::once())->method('reserve')->willReturn($job);
        $store->expects(self::once())->method('release')->with($job, self::callback(
            static fn (mixed $value): bool => is_int($value)
        ));
        $store->expects(self::never())->method('complete');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with('Queue job execution failed.');
        $worker = new Worker($store, new JobRunner($registry, static fn (string $class): JobInterface => $handler), $logger);
        self::assertTrue($worker->runOne());
    }

    public function testLoggerFailureDoesNotPreventRelease(): void
    {
        $registry = $this->registry();
        $job = new JobEnvelope(str_repeat('a', 32), 'example', '{', 1, new RetryPolicy());
        $store = $this->createMock(QueueStoreInterface::class);
        $store->expects(self::once())->method('reserve')->willReturn($job);
        $store->expects(self::once())->method('release')->with($job, self::callback(
            static fn (mixed $value): bool => is_int($value)
        ));
        $store->expects(self::never())->method('complete');
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('warning')->willThrowException(new \RuntimeException('logger failure'));
        $worker = new Worker($store, new JobRunner($registry, static fn (string $class): JobInterface => new TestJob()), $logger);
        self::assertTrue($worker->runOne());
    }

    public function testBatchStopsAtConfiguredCount(): void
    {
        $registry = $this->registry();
        $job = new JobFactory($registry)->make('example', []);
        $store = $this->createMock(QueueStoreInterface::class);
        $store->expects(self::exactly(2))->method('reserve')->willReturn($job);
        $store->expects(self::exactly(2))->method('complete')->with($job);
        $handler = new TestJob();
        $worker = new Worker($store, new JobRunner($registry, static fn (string $class): JobInterface => $handler));
        self::assertSame(2, $worker->runBatch(2));
    }

    public function testBatchStopsWhenQueueIsEmpty(): void
    {
        $store = $this->createMock(QueueStoreInterface::class);
        $store->expects(self::once())->method('reserve')->willReturn(null);
        $store->expects(self::never())->method('complete');
        $worker = new Worker($store, new JobRunner($this->registry(), static fn (string $class): JobInterface => new TestJob()));
        self::assertSame(0, $worker->runBatch());
    }

    public function testBatchRejectsExcessiveLimit(): void
    {
        $store = $this->createMock(QueueStoreInterface::class);
        $store->expects(self::never())->method('reserve');
        $worker = new Worker($store, new JobRunner($this->registry(), static fn (string $class): JobInterface => new TestJob()));
        $this->expectException(\InvalidArgumentException::class);
        $worker->runBatch(101);
    }
}
