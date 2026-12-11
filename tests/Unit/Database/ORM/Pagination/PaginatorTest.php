<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Pagination;

use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Pagination\PaginationException;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use Careminate\Database\ORM\Pagination\Paginator;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    private function user(string $name): User
    {
        $user = new User();
        $user->setAttribute('name', $name);
        return $user;
    }

    /** @return ModelCollection<User> */
    private function collection(): ModelCollection
    {
        return new ModelCollection([$this->user('Alice'), $this->user('Bob'), $this->user('Charlie')]);
    }

    public function testTotalAndCount(): void
    {
        $page = new Paginator($this->collection()->slice(0, 2), new PaginationMetadata(22, 10, 3));
        self::assertSame(22, $page->total());
        self::assertCount(2, $page);
    }

    public function testPositions(): void
    {
        $page = new Paginator($this->collection()->slice(0, 2), new PaginationMetadata(22, 10, 3));
        self::assertSame(21, $page->from());
        self::assertSame(22, $page->to());
    }

    public function testEmptyPositions(): void
    {
        $page = new Paginator($this->collection()->slice(0, 0), new PaginationMetadata(0, 10, 1));
        self::assertNull($page->from());
        self::assertNull($page->to());
    }

    public function testOriginalCollection(): void
    {
        $items = $this->collection();
        self::assertSame($items, new Paginator($items, new PaginationMetadata(3, 10, 1))->items());
    }

    public function testOversized(): void
    {
        $this->expectException(PaginationException::class);
        new Paginator($this->collection(), new PaginationMetadata(3, 1, 1));
    }

    public function testSerialization(): void
    {
        $items = $this->collection();
        $metadata = new PaginationMetadata(3, 10, 1);
        $page = new Paginator($items, $metadata);
        $expected = ['data' => $items->toArray(), 'meta' => [...$metadata->toArray(), 'count' => 3, 'from' => 1, 'to' => 3]];
        self::assertSame($expected, $page->toArray());
        self::assertSame(json_encode($expected, JSON_THROW_ON_ERROR), json_encode($page, JSON_THROW_ON_ERROR));
    }

}
