<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Relationship;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\Schema\Blueprint;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Post;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Profile;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Role;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\User;
use PHPUnit\Framework\TestCase;

final class RelationshipTest extends TestCase
{
    private ConnectionManager $manager;

    private ConnectionInterface $database;

    private ModelManager $models;

    private RelationManager $relations;

    protected function setUp(): void
    {
        $config = new Repository();

        $config->set('database', [
            'default' => 'testing',

            'connections' => [
                'testing' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],

                'secondary' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        ]);

        $this->manager = new ConnectionManager(
            $config
        );

        $this->database = $this->manager
            ->connection();

        $this->models = new ModelManager(
            $this->manager,
            new ModelHydrator()
        );

        $this->relations = $this->models
            ->relations();

        $this->createSchema($this->database);
        $this->seed();
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    private function createSchema(
        ConnectionInterface $database
    ): void {
        $schema = $database->schema();

        $schema->create(
            'users',
            static function (Blueprint $table): void {
                $table->id();
                $table->string('name');
            }
        );

        $schema->create(
            'profiles',
            static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id');
                $table->string('name');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users');
            }
        );

        $schema->create(
            'posts',
            static function (Blueprint $table): void {
                $table->id();

                $table->foreignId('user_id')
                    ->nullable();

                $table->string('title');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users');
            }
        );

        $schema->create(
            'roles',
            static function (Blueprint $table): void {
                $table->id();
                $table->string('name');
            }
        );

        $schema->create(
            'role_user',
            static function (Blueprint $table): void {
                $table->foreignId('user_id');
                $table->foreignId('role_id');

                $table->primary([
                    'user_id',
                    'role_id',
                ]);

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users');

                $table->foreign('role_id')
                    ->references('id')
                    ->on('roles');
            }
        );
    }

    private function seed(): void
    {
        $this->database->table('users')->insertMany([
            ['id' => 1, 'name' => 'First'],
            ['id' => 2, 'name' => 'Second'],
            ['id' => 3, 'name' => 'Third'],
        ]);

        $this->database->table('profiles')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'First Profile',
        ]);

        $this->database->table('posts')->insertMany([
            ['id' => 1, 'user_id' => 1, 'title' => 'A'],
            ['id' => 2, 'user_id' => 1, 'title' => 'B'],
            ['id' => 3, 'user_id' => 2, 'title' => 'C'],
            ['id' => 4, 'user_id' => null, 'title' => 'D'],
        ]);

        $this->database->table('roles')->insertMany([
            ['id' => 1, 'name' => 'Member'],
            ['id' => 2, 'name' => 'Editor'],
        ]);

        $this->database->table('role_user')->insertMany([
            ['user_id' => 1, 'role_id' => 1],
            ['user_id' => 1, 'role_id' => 2],
            ['user_id' => 2, 'role_id' => 1],
        ]);
    }

    private function user(int $id = 1): User
    {
        return $this->models
            ->query(User::class)
            ->findOrFail($id);
    }

    /**
     * @param list<Model> $models
     *
     * @return list<string|int|null>
     */
    private function identifiers(array $models): array
    {
        return array_map(
            static fn (Model $model): string|int|null =>
                $model->key(),
            $models
        );
    }

    public function testLoadsHasOne(): void
    {
        $profile = $this->relations->load(
            $this->user(),
            'profile'
        );

        self::assertInstanceOf(Profile::class, $profile);

        self::assertSame(1, $profile->key());
    }

    public function testMissingHasOneReturnsNull(): void
    {
        $user = $this->user(2);

        self::assertNull(
            $this->relations->load($user, 'profile')
        );

        self::assertTrue(
            $user->relationLoaded('profile')
        );
    }

    public function testLoadsHasMany(): void
    {
        $posts = $this->relations->load(
            $this->user(),
            'posts'
        );

        self::assertIsArray($posts);

        self::assertSame(
            [1, 2],
            $this->identifiers($posts)
        );
    }

    public function testMissingHasManyReturnsEmptyList(): void
    {
        self::assertSame(
            [],
            $this->relations->load(
                $this->user(3),
                'posts'
            )
        );
    }

    public function testLoadsBelongsTo(): void
    {
        $profile = $this->models
            ->query(Profile::class)
            ->findOrFail(1);

        $user = $this->relations->load(
            $profile,
            'user'
        );

        self::assertInstanceOf(User::class, $user);

        self::assertSame(1, $user->key());
    }

    public function testNullableForeignKeyReturnsNull(): void
    {
        $post = $this->models
            ->query(Post::class)
            ->findOrFail(4);

        self::assertNull(
            $this->relations->load($post, 'user')
        );
    }

    public function testLoadsBelongsToMany(): void
    {
        $roles = $this->relations->load(
            $this->user(),
            'roles'
        );

        self::assertIsArray($roles);

        $keys = $this->identifiers($roles);

        sort($keys);

        self::assertSame([1, 2], $keys);
    }

    public function testMissingPivotReturnsEmptyList(): void
    {
        self::assertSame(
            [],
            $this->relations->load(
                $this->user(3),
                'roles'
            )
        );
    }

    public function testLoadsInverseManyToMany(): void
    {
        $role = $this->models
            ->query(Role::class)
            ->findOrFail(1);

        $users = $this->relations->load(
            $role,
            'users'
        );

        self::assertIsArray($users);

        $keys = $this->identifiers($users);

        sort($keys);

        self::assertSame([1, 2], $keys);
    }

    public function testCachesLoadedRelationship(): void
    {
        $user = $this->user();

        $first = $this->relations->load(
            $user,
            'profile'
        );

        $second = $this->relations->load(
            $user,
            'profile'
        );

        self::assertSame($first, $second);
    }

    public function testReloadsRelationship(): void
    {
        $user = $this->user();

        $this->relations->load($user, 'profile');

        $this->database->table('profiles')
            ->where('id', '=', 1)
            ->update(['name' => 'Updated']);

        $profile = $this->relations->reload(
            $user,
            'profile'
        );

        self::assertInstanceOf(Profile::class, $profile);

        self::assertSame(
            'Updated',
            $profile->getAttribute('name')
        );
    }

    public function testForgetsRelationship(): void
    {
        $user = $this->user();

        $this->relations->load($user, 'profile');

        $user->forgetRelation('profile');

        self::assertFalse(
            $user->relationLoaded('profile')
        );
    }

    public function testClearsCacheAfterMutation(): void
    {
        $user = $this->user();

        $this->relations->load($user, 'profile');

        $user->setAttribute('name', 'Changed');

        self::assertFalse(
            $user->relationLoaded('profile')
        );
    }

    public function testClearsCacheAfterRefresh(): void
    {
        $user = $this->user();

        $this->relations->load($user, 'profile');

        $this->models->refresh($user);

        self::assertFalse(
            $user->relationLoaded('profile')
        );
    }

    public function testRejectsUnloadedRelationship(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        $this->user()->getRelation('profile');
    }

    public function testRejectsUndefinedRelationship(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        $this->relations->load(
            $this->user(),
            'undefined'
        );
    }

    public function testRejectsUnsavedModel(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        $this->relations->load(
            new User(),
            'profile'
        );
    }

    public function testRejectsDirtyModel(): void
    {
        $user = $this->user();

        $user->setAttribute('name', 'Changed');

        $this->expectException(
            RelationshipException::class
        );

        $this->relations->load(
            $user,
            'profile'
        );
    }

    public function testRejectsMultipleHasOneMatches(): void
    {
        $this->database->table('profiles')
            ->insert([
                'user_id' => 1,
                'name' => 'Duplicate Profile',
            ]);

        $this->expectException(
            RelationshipException::class
        );

        $this->relations->load(
            $this->user(),
            'profile'
        );
    }

    public function testEagerLoadsMultipleParents(): void
    {
        $users = $this->models
            ->query(User::class)
            ->with(['profile', 'posts', 'roles'])
            ->orderBy('id')
            ->get();

        self::assertCount(3, $users);

        foreach ($users as $user) {
            self::assertTrue(
                $user->relationLoaded('profile')
            );

            self::assertTrue(
                $user->relationLoaded('posts')
            );

            self::assertTrue(
                $user->relationLoaded('roles')
            );
        }

        self::assertNull(
            $users[1]->getRelation('profile')
        );

        self::assertSame(
            [],
            $users[2]->getRelation('posts')
        );
    }

    public function testEagerLoadsFirstModel(): void
    {
        $user = $this->models
            ->query(User::class)
            ->with('profile')
            ->orderBy('id')
            ->firstOrFail();

        self::assertTrue(
            $user->relationLoaded('profile')
        );
    }

    public function testEagerLoadsNestedRelationship(): void
    {
        $user = $this->models
            ->query(User::class)
            ->with('profile.user')
            ->findOrFail(1);

        $profile = $user->getRelation('profile');

        self::assertInstanceOf(Profile::class, $profile);

        self::assertTrue(
            $profile->relationLoaded('user')
        );

        $parent = $profile->getRelation('user');

        self::assertInstanceOf(User::class, $parent);

        self::assertSame(1, $parent->key());
    }

    public function testMergesRepeatedEagerLoadPaths(): void
    {
        $user = $this->models
            ->query(User::class)
            ->with('profile')
            ->with(['profile', 'profile.user'])
            ->findOrFail(1);

        $profile = $user->getRelation('profile');

        self::assertInstanceOf(Profile::class, $profile);

        self::assertTrue(
            $profile->relationLoaded('user')
        );
    }

    public function testEagerLoadsEmptyResult(): void
    {
        self::assertSame(
            [],
            $this->models
                ->query(User::class)
                ->with('profile')
                ->where('id', '=', 999)
                ->get()
        );
    }

    public function testChecksRelationshipExistence(): void
    {
        $relation = $this->relations->relation(
            $this->user(),
            'posts'
        );

        self::assertTrue($relation->exists());

        self::assertSame(2, $relation->count());

        self::assertSame(
            1,
            $relation->first()?->key()
        );
    }

    public function testSerializesLoadedRelationships(): void
    {
        $user = $this->models
            ->query(User::class)
            ->with('profile')
            ->findOrFail(1);

        self::assertArrayHasKey(
            'profile',
            $user->toArray()
        );

        self::assertArrayNotHasKey(
            'profile',
            $user->getAttributes()
        );
    }

    public function testSerializationDoesNotLoadRelations(): void
    {
        $user = $this->user();

        $data = $user->toArray();

        self::assertArrayNotHasKey(
            'profile',
            $data
        );

        self::assertFalse(
            $user->relationLoaded('profile')
        );
    }

    public function testSerializesCircularRelationships(): void
    {
        $user = $this->user();

        $profile = $this->relations->load(
            $user,
            'profile'
        );

        self::assertInstanceOf(Profile::class, $profile);

        $profile->setRelation('user', $user);

        $json = json_encode(
            $user,
            JSON_THROW_ON_ERROR
        );

        self::assertStringContainsString(
            'First Profile',
            $json
        );

        self::assertLessThan(1024, strlen($json));
    }

    public function testRejectsCrossConnectionAssignment(): void
    {
        $secondary = $this->manager
            ->connection('secondary');

        $this->createSchema($secondary);

        $secondary->table('users')->insert([
            'id' => 1,
            'name' => 'Secondary',
        ]);

        $secondary->table('profiles')->insert([
            'user_id' => 1,
            'name' => 'Secondary Profile',
        ]);

        $profile = $this->models
            ->query(Profile::class, 'secondary')
            ->findOrFail(1);

        $this->expectException(
            RelationshipException::class
        );

        $this->user()->setRelation(
            'profile',
            $profile
        );
    }

    public function testPreservesNamedConnection(): void
    {
        $secondary = $this->manager
            ->connection('secondary');

        $this->createSchema($secondary);

        $secondary->table('users')->insert([
            'id' => 1,
            'name' => 'Secondary',
        ]);

        $secondary->table('profiles')->insert([
            'user_id' => 1,
            'name' => 'Secondary Profile',
        ]);

        $user = $this->models
            ->query(User::class, 'secondary')
            ->with('profile')
            ->findOrFail(1);

        $profile = $user->getRelation('profile');

        self::assertInstanceOf(Profile::class, $profile);

        self::assertSame(
            $secondary,
            $profile->persistenceConnection()
        );

        self::assertSame(
            'Secondary Profile',
            $profile->getAttribute('name')
        );
    }

    public function testRejectsInvalidRelationshipCardinality(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        $this->user()->setRelation('profile', []);
    }
}
