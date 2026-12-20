<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Security;

use Careminate\Database\Security\DatabaseSecurityException;
use Careminate\Database\Security\QueryFieldMap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueryFieldMapTest extends TestCase
{
    public function testMapsOnlyConfiguredFields(): void
    {
        $fields = new QueryFieldMap(['name' => 'title'], ['latest' => 'id']);
        self::assertSame('title', $fields->filter('name'));
        self::assertSame('id', $fields->sort('latest'));
        self::assertSame('DESC', QueryFieldMap::direction('desc'));
    }

    public function testFilterDoesNotAllowAnUnmappedColumn(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        new QueryFieldMap(['name' => 'title'], [])->filter('secret');
    }

    public function testSortDoesNotAllowAnUnmappedColumn(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        new QueryFieldMap([], ['latest' => 'id'])->sort('secret');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIdentifiers(): iterable
    {
        yield 'quoted' => ['`name`'];
        yield 'expression' => ['COUNT(id)'];
        yield 'qualified' => ['records.name'];
        yield 'space' => ['id DESC'];
        yield 'comment' => ['id--'];
        yield 'semicolon' => ['id;'];
        yield 'empty' => [''];
    }

    #[DataProvider('invalidIdentifiers')]
    public function testRejectsConfiguredSqlFragments(string $value): void
    {
        $this->expectException(DatabaseSecurityException::class);
        new QueryFieldMap(['name' => $value], []);
    }

    public function testRejectsInvalidSortDirection(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        QueryFieldMap::direction('DESC, secret');
    }
}
