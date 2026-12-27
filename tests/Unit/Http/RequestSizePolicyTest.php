<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\Middleware\RequestSizePolicy;
use InvalidArgumentException;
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
        self::assertSame(400, (new RequestSizePolicy())->rejection(['0', '0'], 0, false));
    }

    public function testMismatch(): void
    {
        self::assertSame(400, (new RequestSizePolicy())->rejection(['1'], 2, false));
    }

    public function testUnknownSize(): void
    {
        self::assertSame(411, (new RequestSizePolicy())->rejection([], null, false));
        self::assertSame(411, (new RequestSizePolicy())->rejection(['1'], null, false));
    }

    public function testOversizedStream(): void
    {
        self::assertSame(413, (new RequestSizePolicy(10))->rejection([], 11, false));
    }

    public function testMalformedLength(): void
    {
        $policy = new RequestSizePolicy();
        foreach (['1, 1', '-1', '+1', '1.0', ' 1', '1 ', ''] as $length) {
            self::assertSame(400, $policy->rejection([$length], 1, false));
        }
    }

    public function testNegativeStreamSizeCannotPass(): void
    {
        $policy = new RequestSizePolicy();
        self::assertSame(400, $policy->rejection([], -1, false));
        self::assertSame(400, $policy->rejection(['0'], -1, false));
    }

    public function testZeroLengthAndLeadingZeroes(): void
    {
        $policy = new RequestSizePolicy(10);
        self::assertNull($policy->rejection([], 0, false));
        self::assertNull($policy->rejection(['000'], 0, false));
        self::assertNull($policy->rejection(['00010'], 10, false));
        self::assertSame(413, $policy->rejection(['00011'], 11, false));
    }

    public function testInvalidLimitIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new RequestSizePolicy(0);
    }
}
