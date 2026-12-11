<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Collection;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\ORM\Collection\CollectionException;
use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;

final class ModelCollectionTest extends TestCase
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

    public function testAll(): void
    {
        self::assertSame(['Alice', 'Bob', 'Charlie'], $this->collection()->pluck('name'));
    }

    public function testCount(): void
    {
        self::assertCount(3, $this->collection());
    }

    public function testEmpty(): void
    {
        self::assertTrue($this->collection()->slice(0, 0)->isEmpty());
    }

    public function testNotEmpty(): void
    {
        self::assertTrue($this->collection()->isNotEmpty());
    }

    public function testGet(): void
    {
        self::assertSame('Bob', $this->collection()->get(1)?->getAttribute('name'));
    }

    public function testMissing(): void
    {
        self::assertNull($this->collection()->get(99));
    }

    public function testFirst(): void
    {
        self::assertSame('Alice', $this->collection()->first()?->getAttribute('name'));
    }

    public function testLast(): void
    {
        self::assertSame('Charlie', $this->collection()->last()?->getAttribute('name'));
    }

    public function testEmptyEnds(): void
    {
        $items = $this->collection()->slice(0, 0);
        self::assertNull($items->first());
        self::assertNull($items->last());
    }

    public function testIteration(): void
    {
        $names = [];
        foreach ($this->collection() as $model) {
            $names[] = $model->getAttribute('name');
        }
        self::assertSame(['Alice', 'Bob', 'Charlie'], $names);
    }

    public function testFilter(): void
    {
        $original = $this->collection();
        $filtered = $original->filter(static fn (User $user): bool => $user->getAttribute('name') !== 'Bob');
        self::assertSame(['Alice', 'Charlie'], $filtered->pluck('name'));
        self::assertCount(3, $original);
    }

    public function testMap(): void
    {
        self::assertSame(['ALICE', 'BOB', 'CHARLIE'], $this->collection()->map(static fn (User $user): string => strtoupper((string) $user->getAttribute('name'))));
    }

    public function testReduce(): void
    {
        self::assertSame(15, $this->collection()->reduce(static fn (int $sum, User $user): int => $sum + strlen((string) $user->getAttribute('name')), 0));
    }

    public function testEach(): void
    {
        $items = $this->collection();
        $items->each(static function (User $user): void {
            $user->setAttribute('active', true);
        });
        self::assertSame([true, true, true], $items->pluck('active'));
    }

    public function testPluckNull(): void
    {
        $user = $this->user('Alice');
        $user->setAttribute('secret', null);
        self::assertSame([null], new ModelCollection([$user])->pluck('secret'));
    }

    public function testMissingAttribute(): void
    {
        $this->expectException(CollectionException::class);
        $this->collection()->pluck('missing');
    }

    public function testKeys(): void
    {
        self::assertSame([null, null, null], $this->collection()->keys());
    }

    public function testSlice(): void
    {
        self::assertSame(['Bob', 'Charlie'], $this->collection()->slice(1, 2)->pluck('name'));
    }

    public function testNegativeOffset(): void
    {
        $this->expectException(CollectionException::class);
        $this->collection()->slice(-1);
    }

    public function testNegativeLength(): void
    {
        $this->expectException(CollectionException::class);
        $this->collection()->slice(0, -1);
    }

    public function testSort(): void
    {
        $original = $this->collection();
        $sorted = $original->sort(static fn (User $a, User $b): int => strcmp((string) $b->getAttribute('name'), (string) $a->getAttribute('name')));
        self::assertSame(['Charlie', 'Bob', 'Alice'], $sorted->pluck('name'));
        self::assertSame(['Alice', 'Bob', 'Charlie'], $original->pluck('name'));
    }

    public function testSameObject(): void
    {
        $user = $this->user('Alice');
        self::assertCount(1, new ModelCollection([$user, $user])->unique());
    }

    public function testDistinctObjects(): void
    {
        self::assertCount(2, new ModelCollection([$this->user('Alice'), $this->user('Alice')])->unique());
    }

    public function testPersistedIdentity(): void
    {
        $database = new Connection('testing', 'sqlite', new SqliteConnector(), ['database' => ':memory:']);
        $hydrator = new ModelHydrator();
        $a = $hydrator->hydrate(User::class, ['id' => 1], $database);
        $b = $hydrator->hydrate(User::class, ['id' => 1], $database);
        self::assertSame([$a], new ModelCollection([$a, $b])->unique()->all());
    }

    public function testDifferentConnections(): void
    {
        $a = new Connection('a', 'sqlite', new SqliteConnector(), ['database' => ':memory:']);
        $b = new Connection('b', 'sqlite', new SqliteConnector(), ['database' => ':memory:']);
        $hydrator = new ModelHydrator();
        self::assertCount(2, new ModelCollection([$hydrator->hydrate(User::class, ['id' => 1], $a), $hydrator->hydrate(User::class, ['id' => 1], $b)])->unique());
    }

    public function testHiddenSerialization(): void
    {
        $user = $this->user('Alice');
        $user->setAttribute('secret', 'hidden-value');
        $items = new ModelCollection([$user]);
        self::assertSame([$user->toArray()], $items->toArray());
        self::assertStringNotContainsString('hidden-value', json_encode($items, JSON_THROW_ON_ERROR));
    }

}
