<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security\Communication;

use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Security\Communication\DeliveryThrottle;
use PHPUnit\Framework\TestCase;

final class DeliveryThrottleTest extends TestCase
{
    public function testPerRecipientAndGlobalLimit(): void
    {
        $throttle = new DeliveryThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 120), new RateLimit(3, 60), new RateLimit(1, 60));
        self::assertTrue($throttle->allow('mail', 'first'));
        self::assertFalse($throttle->allow('mail', 'first'));
        self::assertTrue($throttle->allow('mail', 'second'));
        self::assertFalse($throttle->allow('mail', 'third'));
        self::assertTrue($throttle->allow('notification', 'first'));
    }

    public function testStorageFailureIsClosed(): void
    {
        $limiter = $this->createStub(RateLimiterInterface::class);
        $limiter->method('consume')->willThrowException(new \RuntimeException('internal detail'));
        self::assertFalse((new DeliveryThrottle($limiter))->allow('mail', 'first'));
    }
}
