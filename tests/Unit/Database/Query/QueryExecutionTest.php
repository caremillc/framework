<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Query;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Parameter;
use Careminate\Database\Query\Conditions;
use Careminate\Database\Query\Exception\QueryBuilderException;
use PHPUnit\Framework\TestCase;

final class QueryExecutionTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->connection->execute(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                role TEXT NOT NULL,
                active INTEGER NOT NULL,
                score INTEGER NOT NULL,
                email TEXT NULL
            )'
        );

        $this->connection->table('users')->insertMany([
            [
                'name' => 'Alice',
                'role' => 'admin',
                'active' => true,
                'score' => 10,
                'email' => null,
            ],
            [
                'name' => 'Bob',
                'role' => 'editor',
                'active' => true,
                'score' => 20,
                'email' => 'bob@example.com',
            ],
            [
                'name' => 'Charlie',
                'role' => 'guest',
                'active' => false,
                'score' => 30,
                'email' => null,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $this->connection->disconnect();
    }

    public function testRetrievesAllRecords(): void
    {
        self::assertCount(
            3,
            $this->connection
                ->table('users')
                ->get()
        );
    }

    public function testRetrievesSelectedColumns(): void
    {
        self::assertSame(
            [
                ['name' => 'Alice'],
                ['name' => 'Bob'],
                ['name' => 'Charlie'],
            ],
            $this->connection
                ->table('users')
                ->select(['name'])
                ->orderBy('id')
                ->get()
        );
    }

    public function testFiltersBooleanValues(): void
    {
        self::assertSame(
            2,
            $this->connection
                ->table('users')
                ->where('active', '=', true)
                ->count()
        );
    }

    public function testRetrievesFirstRecord(): void
    {
        self::assertSame(
            ['name' => 'Alice'],
            $this->connection
                ->table('users')
                ->select(['name'])
                ->orderBy('id')
                ->first()
        );
    }

    public function testReturnsNullForMissingRecord(): void
    {
        self::assertNull(
            $this->connection
                ->table('users')
                ->where('id', '=', 999)
                ->first()
        );
    }

    public function testFirstDoesNotMutateOriginalBuilder(): void
    {
        $builder = $this->connection
            ->table('users')
            ->orderBy('id');

        $builder->first();

        self::assertCount(
            3,
            $builder->get()
        );
    }

    public function testRetrievesScalarColumn(): void
    {
        self::assertSame(
            'Bob',
            $this->connection
                ->table('users')
                ->where('id', '=', 2)
                ->value('name')
        );
    }

    public function testChecksRecordExistence(): void
    {
        self::assertTrue(
            $this->connection
                ->table('users')
                ->where('id', '=', 1)
                ->exists()
        );

        self::assertFalse(
            $this->connection
                ->table('users')
                ->where('id', '=', 999)
                ->exists()
        );
    }

    public function testExecutesNestedConditions(): void
    {
        $records = $this->connection
            ->table('users')
            ->where('active', '=', true)
            ->whereGroup(
                static function (
                    Conditions $conditions
                ): void {
                    $conditions
                        ->where('role', '=', 'admin')
                        ->orWhere('role', '=', 'guest');
                }
            )
            ->select(['name'])
            ->get();

        self::assertSame(
            [['name' => 'Alice']],
            $records
        );
    }

    public function testExecutesMembershipCondition(): void
    {
        self::assertSame(
            2,
            $this->connection
                ->table('users')
                ->whereIn('id', [1, 3])
                ->count()
        );
    }

    public function testEmptyMembershipReturnsNoRecords(): void
    {
        self::assertSame(
            [],
            $this->connection
                ->table('users')
                ->whereIn('id', [])
                ->get()
        );
    }

    public function testExecutesNullCondition(): void
    {
        self::assertSame(
            2,
            $this->connection
                ->table('users')
                ->whereNull('email')
                ->count()
        );
    }

    public function testExecutesBetweenCondition(): void
    {
        self::assertSame(
            2,
            $this->connection
                ->table('users')
                ->whereBetween('score', 10, 20)
                ->count()
        );
    }

    public function testExecutesPagination(): void
    {
        self::assertSame(
            [['name' => 'Bob']],
            $this->connection
                ->table('users')
                ->select(['name'])
                ->orderBy('id')
                ->limit(1)
                ->offset(1)
                ->get()
        );
    }

    public function testHonorsZeroLimit(): void
    {
        $builder = $this->connection
            ->table('users')
            ->limit(0);

        self::assertSame([], $builder->get());
        self::assertNull($builder->first());
        self::assertFalse($builder->exists());
    }

    public function testExecutesOffsetWithoutLimit(): void
    {
        self::assertSame(
            [['name' => 'Charlie']],
            $this->connection
                ->table('users')
                ->select(['name'])
                ->orderBy('id')
                ->offset(2)
                ->get()
        );
    }

    public function testExecutesAggregateFunctions(): void
    {
        $builder = $this->connection->table('users');

        self::assertSame(3, $builder->count());
        self::assertSame(60, $builder->sum('score'));
        self::assertSame(20.0, $builder->avg('score'));
        self::assertSame(10, $builder->min('score'));
        self::assertSame(30, $builder->max('score'));
    }

    public function testExecutesDistinctSelection(): void
    {
        self::assertSame(
            [
                ['active' => 0],
                ['active' => 1],
            ],
            $this->connection
                ->table('users')
                ->select(['active'])
                ->distinct()
                ->orderBy('active')
                ->get()
        );
    }

    public function testExecutesLeftJoin(): void
    {
        $this->connection->execute(
            'CREATE TABLE profiles (
                user_id INTEGER NOT NULL,
                city TEXT NOT NULL
            )'
        );

        $this->connection
            ->table('profiles')
            ->insert([
                'user_id' => 1,
                'city' => 'Example City',
            ]);

        $records = $this->connection
            ->table('users')
            ->leftJoin(
                'profiles',
                'users.id',
                '=',
                'profiles.user_id'
            )
            ->select([
                'users.name',
                'profiles.city',
            ])
            ->orderBy('users.id')
            ->get();

        self::assertSame(
            [
                ['name' => 'Alice', 'city' => 'Example City'],
                ['name' => 'Bob', 'city' => null],
                ['name' => 'Charlie', 'city' => null],
            ],
            $records
        );
    }

    public function testExecutesGroupByAndHaving(): void
    {
        self::assertSame(
            [['active' => 1]],
            $this->connection
                ->table('users')
                ->select(['active'])
                ->groupBy('active')
                ->having('active', '=', 1)
                ->get()
        );
    }

    public function testInsertsAndReturnsIdentifier(): void
    {
        $identifier = $this->connection
            ->table('users')
            ->insertGetId([
                'name' => 'Example',
                'role' => 'guest',
                'active' => true,
                'score' => 40,
            ]);

        self::assertSame('4', $identifier);
    }

    public function testBulkInsertionNormalizesColumnOrder(): void
    {
        $this->connection->execute(
            'CREATE TABLE examples (
                name TEXT,
                score INTEGER
            )'
        );

        $affected = $this->connection
            ->table('examples')
            ->insertMany([
                ['name' => 'First', 'score' => 1],
                ['score' => 2, 'name' => 'Second'],
            ]);

        self::assertSame(2, $affected);

        self::assertSame(
            [
                ['name' => 'First', 'score' => 1],
                ['name' => 'Second', 'score' => 2],
            ],
            $this->connection
                ->table('examples')
                ->orderBy('score')
                ->get()
        );
    }

    public function testUpdatesOnlyMatchingRecords(): void
    {
        self::assertSame(
            1,
            $this->connection
                ->table('users')
                ->where('id', '=', 2)
                ->update(['score' => 99])
        );

        self::assertSame(
            99,
            $this->connection
                ->table('users')
                ->where('id', '=', 2)
                ->value('score')
        );

        self::assertSame(
            10,
            $this->connection
                ->table('users')
                ->where('id', '=', 1)
                ->value('score')
        );
    }

    public function testDeletesOnlyMatchingRecords(): void
    {
        self::assertSame(
            1,
            $this->connection
                ->table('users')
                ->where('id', '=', 2)
                ->delete()
        );

        self::assertSame(
            2,
            $this->connection
                ->table('users')
                ->count()
        );
    }

    public function testAllowsExplicitUnrestrictedMutation(): void
    {
        self::assertSame(
            3,
            $this->connection
                ->table('users')
                ->allowUnrestrictedMutation()
                ->delete()
        );

        self::assertSame(
            0,
            $this->connection
                ->table('users')
                ->count()
        );
    }

    public function testPreservesExplicitBinaryBinding(): void
    {
        $this->connection->execute(
            'CREATE TABLE documents (contents BLOB)'
        );

        $contents = "ABC\x00\xFFDEF";

        $this->connection
            ->table('documents')
            ->insert([
                'contents' => Parameter::binary($contents),
            ]);

        self::assertSame(
            $contents,
            $this->connection
                ->table('documents')
                ->value('contents')
        );
    }

    public function testPreservesQuotedTextAsData(): void
    {
        $name = "Example ' quoted value";

        $this->connection
            ->table('users')
            ->where('id', '=', 1)
            ->update(['name' => $name]);

        self::assertSame(
            $name,
            $this->connection
                ->table('users')
                ->where('name', '=', $name)
                ->value('name')
        );
    }

    public function testRejectsUnsupportedAggregateState(): void
    {
        $this->expectException(
            QueryBuilderException::class
        );

        $this->connection
            ->table('users')
            ->limit(1)
            ->count();
    }
}
