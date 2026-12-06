<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Query;

use Careminate\Database\Query\Exception\QueryBuilderException;
use Careminate\Database\Query\Grammar\MySqlGrammar;
use Careminate\Database\Query\Grammar\SqliteGrammar;
use Careminate\Database\Query\GrammarFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GrammarTest extends TestCase
{
    public function testQuotesMySqlIdentifiers(): void
    {
        $grammar = new MySqlGrammar();

        self::assertSame(
            '`users`',
            $grammar->table('users')
        );

        self::assertSame(
            '`users`.`id`',
            $grammar->column('users.id')
        );
    }

    public function testQuotesSqliteIdentifiers(): void
    {
        $grammar = new SqliteGrammar();

        self::assertSame(
            '"users"',
            $grammar->table('users')
        );

        self::assertSame(
            '"users"."id"',
            $grammar->column('users.id')
        );
    }

    public function testSupportsProjectionWildcards(): void
    {
        $grammar = new MySqlGrammar();

        self::assertSame(
            '*',
            $grammar->column('*', true)
        );

        self::assertSame(
            '`users`.*',
            $grammar->column('users.*', true)
        );
    }

    #[DataProvider('invalidIdentifiers')]
    public function testRejectsInvalidIdentifier(
        string $identifier
    ): void {
        $this->expectException(
            QueryBuilderException::class
        );

        new SqliteGrammar()->column($identifier);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ['user name'];
        yield 'expression' => ['COUNT(*)'];
        yield 'alias' => ['users AS u'];
        yield 'quoted' => ['"users"'];
        yield 'semicolon' => ['users;'];
        yield 'empty segment' => ['users..id'];
        yield 'wildcard' => ['*'];
        yield 'invalid qualification' => ['users.*.id'];
    }

    public function testRejectsInvalidOperator(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        new MySqlGrammar()->operator('invalid');
    }

    public function testRejectsInvalidSortDirection(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        new SqliteGrammar()->direction('invalid');
    }

    public function testCompilesLimitAndOffset(): void
    {
        self::assertSame(
            ' LIMIT 20 OFFSET 10',
            new MySqlGrammar()->limitOffset(20, 10)
        );
    }

    public function testCompilesMySqlOffsetWithoutLimit(): void
    {
        self::assertSame(
            ' LIMIT 18446744073709551615 OFFSET 10',
            new MySqlGrammar()->limitOffset(null, 10)
        );
    }

    public function testCompilesSqliteOffsetWithoutLimit(): void
    {
        self::assertSame(
            ' LIMIT -1 OFFSET 10',
            new SqliteGrammar()->limitOffset(null, 10)
        );
    }

    public function testRejectsNegativeLimit(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        new SqliteGrammar()->limitOffset(-1, null);
    }

    public function testResolvesGrammarByDriver(): void
    {
        self::assertInstanceOf(
            MySqlGrammar::class,
            GrammarFactory::create('mysql')
        );

        self::assertInstanceOf(
            SqliteGrammar::class,
            GrammarFactory::create('sqlite')
        );
    }

    public function testRejectsUnsupportedDriver(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        GrammarFactory::create('unsupported');
    }
}
