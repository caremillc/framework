<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\Middleware\RequestSizePolicy;
use PHPUnit\Framework\TestCase;

final class RequestSizePolicyTest extends TestCase
{
    public function testExactLimit(): void
    {
        self::assertNull((new RequestSizePolicy(10))->rejection(['10'], 10, false));
    }
    public function testHugeLength(): void
    {
        self::assertSame(413, (new RequestSizePolicy(10))->rejection(['99999999999999999999999'], null, false));
    }
    public function testConflictingFraming(): void
    {
        self::assertSame(400, (new RequestSizePolicy())->rejection(['0'], 0, true));
    }
    public function testDuplicateLength(): void
    {
        self::assertSame(400, (new RequestSizePolicy())->rejection(['0','0'], 0, false));
    }
    public function testMismatch(): void
    {
        self::assertSame(400, (new RequestSizePolicy())->rejection(['1'], 2, false));
    }
    public function testUnknownSize(): void
    {
        self::assertSame(411, (new RequestSizePolicy())->rejection([], null, false));
    }
    public function testOversizedStream(): void
    {
        self::assertSame(413, (new RequestSizePolicy(10))->rejection([], 11, false));
    }
    public function testMalformedLength(): void
    {
        self::assertSame(400, (new RequestSizePolicy())->rejection(['1, 1'], 1, false));
    }
}
