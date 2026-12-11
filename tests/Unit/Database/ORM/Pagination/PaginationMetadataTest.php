<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Pagination;

use Careminate\Database\ORM\Pagination\PaginationException;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use PHPUnit\Framework\TestCase;

final class PaginationMetadataTest extends TestCase
{
    public function testFirst(): void
    {
        $metadata = new PaginationMetadata(137, 15, 1);
        self::assertSame(0, $metadata->offset);
    }

    public function testMiddle(): void
    {
        $metadata = new PaginationMetadata(137, 15, 3);
        self::assertSame(30, $metadata->offset);
    }

    public function testExact(): void
    {
        $metadata = new PaginationMetadata(100, 10, 1);
        self::assertSame(10, $metadata->lastPage);
    }

    public function testPartial(): void
    {
        $metadata = new PaginationMetadata(101, 10, 11);
        self::assertSame(11, $metadata->lastPage);
    }

    public function testEmpty(): void
    {
        $metadata = new PaginationMetadata(0, 15, 1);
        self::assertSame(1, $metadata->lastPage);
    }

    public function testOutOfRange(): void
    {
        $metadata = new PaginationMetadata(20, 10, 3);
        self::assertSame(true, $metadata->isOutOfRange());
    }

    public function testNext(): void
    {
        $metadata = new PaginationMetadata(50, 10, 3);
        self::assertSame(4, $metadata->nextPage());
    }

    public function testPrevious(): void
    {
        $metadata = new PaginationMetadata(50, 10, 3);
        self::assertSame(2, $metadata->previousPage());
    }

    public function testNoPrevious(): void
    {
        $metadata = new PaginationMetadata(50, 10, 1);
        self::assertSame(null, $metadata->previousPage());
    }

    public function testNoNext(): void
    {
        $metadata = new PaginationMetadata(50, 10, 5);
        self::assertSame(null, $metadata->nextPage());
    }

    public function testMaxSize(): void
    {
        $metadata = new PaginationMetadata(300, 100, 3);
        self::assertSame(200, $metadata->offset);
    }

    public function testLargeTotal(): void
    {
        $metadata = new PaginationMetadata(PHP_INT_MAX, 1, 1);
        self::assertSame(PHP_INT_MAX, $metadata->lastPage);
    }

    public function testNegativeTotal(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(-1, 15, 1);
    }

    public function testZeroSize(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, 0, 1);
    }

    public function testNegativeSize(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, -1, 1);
    }

    public function testOversize(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, 101, 1);
    }

    public function testZeroPage(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, 15, 0);
    }

    public function testNegativePage(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, 15, -1);
    }

    public function testOverflow(): void
    {
        $this->expectException(PaginationException::class);
        new PaginationMetadata(1, 100, PHP_INT_MAX);
    }

}
