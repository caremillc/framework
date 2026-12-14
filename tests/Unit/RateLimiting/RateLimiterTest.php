<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\RateLimiting;

use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\RateLimiting\Store\FileStore;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    public function testExhaustion(): void
    {
        $limiter = new RateLimiter(new ArrayStore(), static fn (): int => 1000);
        $limit = new RateLimit(2, 60);
        self::assertSame(1, $limiter->consume('a', $limit)->remaining);
        self::assertTrue($limiter->consume('a', $limit)->allowed);
        $denied = $limiter->consume('a', $limit);
        self::assertFalse($denied->allowed);
        self::assertSame(60, $denied->retryAfter);
    }

    public function testExpiration(): void
    {
        $store = new ArrayStore();
        $limit = new RateLimit(1, 60);
        $first = new RateLimiter($store, static fn (): int => 1000);
        $later = new RateLimiter($store, static fn (): int => 1060);
        self::assertTrue($first->consume('a', $limit)->allowed);
        self::assertFalse($first->consume('a', $limit)->allowed);
        self::assertTrue($later->consume('a', $limit)->allowed);
    }

    public function testKeysAreIndependent(): void
    {
        $limiter = new RateLimiter(new ArrayStore(), static fn (): int => 1000);
        $limit = new RateLimit(1, 60);
        self::assertTrue($limiter->consume('a', $limit)->allowed);
        self::assertTrue($limiter->consume('b', $limit)->allowed);
    }

    public function testInvalidLimit(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RateLimit(0, 60);
    }

    public function testFilePersistence(): void
    {
        $directory = sys_get_temp_dir() . '/caremi-rate-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));
        try {
            $limit = new RateLimit(1, 60);
            $first = new RateLimiter(new FileStore($directory), static fn (): int => 1000);
            $second = new RateLimiter(new FileStore($directory), static fn (): int => 1001);
            self::assertTrue($first->consume('a', $limit)->allowed);
            $result = $second->consume('a', $limit);
            self::assertFalse($result->allowed);
            self::assertSame(59, $result->retryAfter);
        } finally {
            foreach (['counters.json', 'counters.lock', 'counters.tmp'] as $file) {
                if (is_file($directory . '/' . $file)) {
                    unlink($directory . '/' . $file);
                }
            }
            rmdir($directory);
        }
    }
}
