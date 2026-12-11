<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Pagination;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\ModelQuery;
use Careminate\Database\ORM\Pagination\PaginationException;
use Careminate\Database\Schema\Blueprint;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Profile;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\User;
use PHPUnit\Framework\TestCase;

final class ModelPaginationTest extends TestCase
{
    private ConnectionManager $manager;
    private ConnectionInterface $database;
    private ModelManager $models;

    protected function setUp(): void
    {
        $config = new Repository();
        $config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
        $this->manager = new ConnectionManager($config);
        $this->database = $this->manager->connection();
        $this->models = new ModelManager($this->manager, new ModelHydrator());
        $this->database->schema()->create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        $this->database->schema()->create('profiles', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('name');
        });
        for ($id = 1; $id <= 5; ++$id) {
            $this->database->table('users')->insert(['id' => $id, 'name' => 'Example']);
        }
        $this->database->table('profiles')->insert(['user_id' => 3, 'name' => 'Third Profile']);
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    /** @return ModelQuery<User> */
    private function query(): ModelQuery
    {
        return $this->models->query(User::class);
    }

    public function testCollection(): void
    {
        self::assertSame([1, 2, 3, 4, 5], $this->query()->orderBy('id')->collection()->keys());
    }

    public function testFirstPage(): void
    {
        $page = $this->query()->paginate(2, 1);
        self::assertSame(5, $page->total());
        self::assertSame(3, $page->lastPage());
        self::assertSame([1, 2], $page->items()->keys());
    }

    public function testMiddlePage(): void
    {
        self::assertSame([3, 4], $this->query()->paginate(2, 2)->items()->keys());
    }

    public function testLastPage(): void
    {
        $page = $this->query()->paginate(2, 3);
        self::assertSame([5], $page->items()->keys());
        self::assertFalse($page->hasMorePages());
    }

    public function testFiltered(): void
    {
        $page = $this->query()->where('id', '>', 2)->paginate(2);
        self::assertSame(3, $page->total());
        self::assertSame([3, 4], $page->items()->keys());
    }

    public function testEmpty(): void
    {
        $page = $this->query()->where('id', '=', 999)->paginate();
        self::assertSame(0, $page->total());
        self::assertCount(0, $page);
    }

    public function testOutOfRange(): void
    {
        $page = $this->query()->paginate(2, 99);
        self::assertTrue($page->isOutOfRange());
        self::assertSame(99, $page->currentPage());
        self::assertCount(0, $page);
    }

    public function testPreserveQuery(): void
    {
        $query = $this->query()->orderBy('id');
        self::assertSame([1, 2], $query->paginate(2)->items()->keys());
        self::assertSame([3, 4], $query->paginate(2, 2)->items()->keys());
        self::assertCount(5, $query->get());
    }

    public function testDescending(): void
    {
        self::assertSame([5, 4], $this->query()->orderBy('id', 'DESC')->paginate(2)->items()->keys());
    }

    public function testTieBreaker(): void
    {
        self::assertSame([3, 4], $this->query()->orderBy('name')->paginate(2, 2)->items()->keys());
    }

    public function testRejectLimit(): void
    {
        $this->expectException(PaginationException::class);
        $this->query()->limit(2)->paginate();
    }

    public function testRejectOffset(): void
    {
        $this->expectException(PaginationException::class);
        $this->query()->offset(1)->paginate();
    }

    public function testEagerLoading(): void
    {
        $users = $this->query()->with('profile')->paginate(2, 2)->items()->all();
        self::assertCount(2, $users);
        $profile = $users[0]->getRelation('profile');
        self::assertInstanceOf(Profile::class, $profile);
        self::assertSame('Third Profile', $profile->getAttribute('name'));
        self::assertNull($users[1]->getRelation('profile'));
    }

    public function testCollectionLoad(): void
    {
        $items = $this->query()->collection();
        self::assertSame($items, $items->load($this->models->relations(), 'profile'));
        foreach ($items as $user) {
            self::assertTrue($user->relationLoaded('profile'));
        }
    }

    public function testArrayContract(): void
    {
        self::assertCount(5, $this->query()->get());
    }

}
