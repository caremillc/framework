<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Health;

use Careminate\Health\Contract\HealthCheckInterface;
use Careminate\Health\Exception\HealthException;
use Careminate\Health\HealthManager;
use Careminate\Health\HealthStatus;
use PHPUnit\Framework\TestCase;

final class HealthTest extends TestCase
{
    private function check(bool $passes): HealthCheckInterface
    {
        return new class ($passes) implements HealthCheckInterface {
            public function __construct(private bool $passes)
            {
            }
            public function check(): bool
            {
                return $this->passes;
            }
        };
    }
    public function testEmpty(): void
    {
        self::assertSame(HealthStatus::Unhealthy, (new HealthManager())->report()->status());
    }
    public function testHealthy(): void
    {
        $m = new HealthManager();
        $m->register('ok', fn (): HealthCheckInterface => $this->check(true));
        self::assertSame(HealthStatus::Healthy, $m->report()->status());
    }
    public function testDegraded(): void
    {
        $m = new HealthManager();
        $m->register('optional', fn (): HealthCheckInterface => $this->check(false), false);
        self::assertSame(HealthStatus::Degraded, $m->report()->status());
    }
    public function testCritical(): void
    {
        $m = new HealthManager();
        $m->register('optional', fn (): HealthCheckInterface => $this->check(false), false);
        $m->register('critical', fn (): HealthCheckInterface => $this->check(false));
        self::assertSame(HealthStatus::Unhealthy, $m->report()->status());
    }
    public function testFactoryFailureIsolated(): void
    {
        $m = new HealthManager();
        $m->register('broken', static fn (): HealthCheckInterface => throw new \RuntimeException('secret'));
        $m->register('ok', fn (): HealthCheckInterface => $this->check(true));
        $r = $m->report();
        self::assertCount(2, $r->checks);
        self::assertSame(HealthStatus::Healthy, $r->checks[1]->status);
        self::assertStringNotContainsString('secret', json_encode($r, JSON_THROW_ON_ERROR));
    }
    public function testDuplicate(): void
    {
        $m = new HealthManager();
        $m->register('ok', fn (): HealthCheckInterface => $this->check(true));
        $this->expectException(HealthException::class);
        $m->register('ok', fn (): HealthCheckInterface => $this->check(true));
    }
}
