<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Query;

use Careminate\Database\Connection;
use Careminate\Database\Connector\MySqlConnector;
use Careminate\Database\Query\Conditions;
use Careminate\Database\Query\Contract\BuilderInterface;
use Careminate\Database\Query\Exception\QueryBuilderException;
use PHPUnit\Framework\TestCase;

final class BuilderTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(
            'testing',
            'mysql',
            new MySqlConnector(),
            []
        );
    }

    private function builder(): BuilderInterface
    {
        return $this->connection->table('users');
    }

    public function testImplementsBuilderContract(): void
    {
        self::assertInstanceOf(
            BuilderInterface::class,
            $this->builder()
        );
    }

    public function testCompilesDefaultSelect(): void
    {
        self::assertSame(
            'SELECT * FROM `users`',
            $this->builder()->toSql()
        );
    }

    public function testCompilationDoesNotConnect(): void
    {
        $this->builder()
            ->where('id', '=', 42)
            ->compile();

        self::assertFalse(
            $this->connection->isConnected()
        );
    }

    public function testCompilesSelectedColumns(): void
    {
        self::assertSame(
            'SELECT `id`, `name` FROM `users`',
            $this->builder()
                ->select(['id', 'name'])
                ->toSql()
        );
    }

    public function testCompilesDistinct(): void
    {
        self::assertSame(
            'SELECT DISTINCT `name` FROM `users`',
            $this->builder()
                ->select(['name'])
                ->distinct()
                ->toSql()
        );
    }

    public function testCompilesWhereAndBindings(): void
    {
        $query = $this->builder()
            ->where('active', '=', true)
            ->where('id', '>', 10)
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` '
            . 'WHERE `active` = ? AND `id` > ?',
            $query->sql
        );

        self::assertSame(
            [true, 10],
            $query->bindings
        );
    }

    public function testCompilesOrWhere(): void
    {
        $query = $this->builder()
            ->where('id', '=', 1)
            ->orWhere('id', '=', 2)
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` '
            . 'WHERE `id` = ? OR `id` = ?',
            $query->sql
        );

        self::assertSame([1, 2], $query->bindings);
    }

    public function testCompilesNestedConditions(): void
    {
        $query = $this->builder()
            ->where('active', '=', true)
            ->whereGroup(
                static function (
                    Conditions $conditions
                ): void {
                    $conditions
                        ->where('role', '=', 'admin')
                        ->orWhere('role', '=', 'editor');
                }
            )
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` WHERE `active` = ? '
            . 'AND (`role` = ? OR `role` = ?)',
            $query->sql
        );

        self::assertSame(
            [true, 'admin', 'editor'],
            $query->bindings
        );
    }

    public function testRejectsEmptyNestedGroup(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()->whereGroup(
            static function (
                Conditions $conditions
            ): void {
            }
        );
    }

    public function testCompilesWhereIn(): void
    {
        $query = $this->builder()
            ->whereIn('id', [1, 2, 3])
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` WHERE `id` IN (?, ?, ?)',
            $query->sql
        );

        self::assertSame(
            [1, 2, 3],
            $query->bindings
        );
    }

    public function testCompilesEmptyWhereIn(): void
    {
        $query = $this->builder()
            ->whereIn('id', [])
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` WHERE 1 = 0',
            $query->sql
        );

        self::assertSame([], $query->bindings);
    }

    public function testCompilesEmptyWhereNotIn(): void
    {
        self::assertSame(
            'SELECT * FROM `users` WHERE 1 = 1',
            $this->builder()
                ->whereNotIn('id', [])
                ->toSql()
        );
    }

    public function testCompilesNullConditions(): void
    {
        $query = $this->builder()
            ->where('email', '=', null)
            ->whereNotNull('name')
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` '
            . 'WHERE `email` IS NULL AND `name` IS NOT NULL',
            $query->sql
        );

        self::assertSame([], $query->bindings);
    }

    public function testCompilesBetweenCondition(): void
    {
        $query = $this->builder()
            ->whereBetween('id', 10, 20)
            ->compile();

        self::assertSame(
            'SELECT * FROM `users` WHERE `id` BETWEEN ? AND ?',
            $query->sql
        );

        self::assertSame([10, 20], $query->bindings);
    }

    public function testCompilesInnerJoin(): void
    {
        self::assertSame(
            'SELECT `users`.`id`, `profiles`.`city` '
            . 'FROM `users` INNER JOIN `profiles` '
            . 'ON `users`.`id` = `profiles`.`user_id`',
            $this->builder()
                ->select(['users.id', 'profiles.city'])
                ->join(
                    'profiles',
                    'users.id',
                    '=',
                    'profiles.user_id'
                )
                ->toSql()
        );
    }

    public function testCompilesLeftJoin(): void
    {
        self::assertStringContainsString(
            'LEFT JOIN `profiles` '
            . 'ON `users`.`id` = `profiles`.`user_id`',
            $this->builder()
                ->leftJoin(
                    'profiles',
                    'users.id',
                    '=',
                    'profiles.user_id'
                )
                ->toSql()
        );
    }

    public function testCompilesGroupByAndHaving(): void
    {
        $query = $this->builder()
            ->select(['role'])
            ->where('active', '=', true)
            ->groupBy('role')
            ->having('role', '!=', 'guest')
            ->compile();

        self::assertSame(
            'SELECT `role` FROM `users` '
            . 'WHERE `active` = ? '
            . 'GROUP BY `role` HAVING `role` != ?',
            $query->sql
        );

        self::assertSame(
            [true, 'guest'],
            $query->bindings
        );
    }

    public function testCompilesOrderingAndPagination(): void
    {
        self::assertSame(
            'SELECT * FROM `users` '
            . 'ORDER BY `name` ASC, `id` DESC '
            . 'LIMIT 20 OFFSET 10',
            $this->builder()
                ->orderBy('name')
                ->orderBy('id', 'desc')
                ->limit(20)
                ->offset(10)
                ->toSql()
        );
    }

    public function testBuildersAreIndependent(): void
    {
        $first = $this->builder()
            ->where('id', '=', 1);

        $second = $this->builder();

        self::assertSame([1], $first->bindings());
        self::assertSame([], $second->bindings());
    }

    public function testClonesHaveIndependentConditions(): void
    {
        $original = $this->builder()
            ->where('active', '=', true);

        $copy = clone $original;

        $copy->where('id', '=', 42);

        self::assertSame(
            [true],
            $original->bindings()
        );

        self::assertSame(
            [true, 42],
            $copy->bindings()
        );
    }

    public function testRejectsUnrestrictedUpdate(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()->update([
            'active' => false,
        ]);
    }

    public function testRejectsUnrestrictedDelete(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()->delete();
    }

    public function testRejectsEmptyNotInMutation(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()
            ->whereNotIn('id', [])
            ->delete();
    }

    public function testRejectsLimitedMutation(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()
            ->where('active', '=', false)
            ->limit(1)
            ->delete();
    }

    public function testRejectsConditionalInsert(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()
            ->where('id', '=', 1)
            ->insert(['name' => 'Example']);
    }

    public function testRejectsInconsistentBulkRecords(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()->insertMany([
            ['name' => 'First'],
            ['email' => 'second@example.com'],
        ]);
    }

    public function testRejectsHavingWithoutGroupBy(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->builder()
            ->having('id', '>', 1)
            ->compile();
    }
}
