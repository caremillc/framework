<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\Exception\ModelNotFoundException;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\ModelState;
use Careminate\Database\Schema\Blueprint;
use Careminate\Tests\Fixtures\Database\ORM\Role;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ModelManagerTest extends TestCase
{
    private ConnectionManager $manager;

    private ConnectionInterface $database;

    private ModelManager $models;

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

        $this->createSchema($this->database);
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    private function createSchema(
        ConnectionInterface $database
    ): void {
        $database->schema()->create(
            'users',
            static function (Blueprint $table): void {
                $table->id();

                $table->string('name', 150);

                $table->string('email', 254)
                    ->unique();

                $table->boolean('active')
                    ->default(true);

                $table->string('secret')
                    ->nullable();

                $table->timestamps();
            }
        );

        $database->schema()->create(
            'roles',
            static function (Blueprint $table): void {
                $table->string('code', 50);

                $table->string('name', 150);

                $table->primary('code');
            }
        );
    }

    private function createUser(
        string $email = 'example@example.com',
        string $name = 'Example User'
    ): User {
        return $this->models->create(
            User::class,
            [
                'name' => $name,
                'email' => $email,
            ]
        );
    }

    public function testCreatesPersistedModel(): void
    {
        $user = $this->createUser();

        self::assertTrue($user->exists());

        self::assertSame(1, $user->key());

        self::assertFalse($user->isDirty());
    }

    public function testRetrievesDatabaseDefaults(): void
    {
        $user = $this->createUser();

        self::assertSame(
            true,
            $user->getAttribute('active')
        );

        self::assertTrue(
            $user->hasAttribute('secret')
        );
    }

    public function testCreatesManagedTimestamps(): void
    {
        $user = $this->createUser();

        self::assertIsString(
            $user->getAttribute('created_at')
        );

        self::assertSame(
            $user->getAttribute('created_at'),
            $user->getAttribute('updated_at')
        );
    }

    public function testFindsModelByPrimaryKey(): void
    {
        $this->createUser();

        $user = $this->models
            ->query(User::class)
            ->findOrFail(1);

        self::assertSame(
            'Example User',
            $user->getAttribute('name')
        );
    }

    public function testReturnsNullForMissingModel(): void
    {
        self::assertNull(
            $this->models
                ->query(User::class)
                ->find(999)
        );
    }

    public function testThrowsForMissingModel(): void
    {
        $this->expectException(
            ModelNotFoundException::class
        );

        $this->models
            ->query(User::class)
            ->findOrFail(999);
    }

    public function testFiltersModels(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $user = $this->models
            ->query(User::class)
            ->where(
                'email',
                '=',
                'second@example.com'
            )
            ->firstOrFail();

        self::assertSame(
            'second@example.com',
            $user->getAttribute('email')
        );
    }

    public function testReturnsMultipleModels(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $users = $this->models
            ->query(User::class)
            ->orderBy('id')
            ->get();

        self::assertCount(2, $users);

        self::assertSame(1, $users[0]->key());

        self::assertSame(2, $users[1]->key());
    }

    public function testSupportsLimitAndOffset(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $users = $this->models
            ->query(User::class)
            ->orderBy('id')
            ->limit(1)
            ->offset(1)
            ->get();

        self::assertCount(1, $users);

        self::assertSame(2, $users[0]->key());
    }

    public function testCountsModels(): void
    {
        $this->createUser();

        self::assertSame(
            1,
            $this->models
                ->query(User::class)
                ->count()
        );
    }

    public function testChecksModelExistence(): void
    {
        self::assertFalse(
            $this->models
                ->query(User::class)
                ->exists()
        );

        $this->createUser();

        self::assertTrue(
            $this->models
                ->query(User::class)
                ->exists()
        );
    }

    public function testFindDoesNotMutateOriginalQuery(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $query = $this->models->query(
            User::class
        );

        self::assertSame(
            1,
            $query->findOrFail(1)->key()
        );

        self::assertSame(
            2,
            $query->findOrFail(2)->key()
        );

        self::assertSame(2, $query->count());
    }

    public function testRejectsDisjunctionInPrimaryKeyLookup(): void
    {
        $query = $this->models
            ->query(User::class)
            ->where('active', '=', true)
            ->orWhere('id', '=', 1);

        $this->expectException(
            ModelException::class
        );

        $query->find(2);
    }

    public function testUpdatesPersistedModel(): void
    {
        $user = $this->createUser();

        $user->setAttribute(
            'name',
            'Updated User'
        );

        $this->models->save($user);

        self::assertFalse($user->isDirty());

        self::assertSame(
            'Updated User',
            $this->models
                ->query(User::class)
                ->findOrFail(1)
                ->getAttribute('name')
        );
    }

    public function testSavesNewModel(): void
    {
        $user = new User();

        $user->fill([
            'name' => 'Example',
            'email' => 'example@example.com',
        ]);

        $this->models->save($user);

        self::assertTrue($user->exists());

        self::assertSame(1, $user->key());
    }

    public function testSavingCleanModelDoesNotInsertAgain(): void
    {
        $user = $this->createUser();

        $this->models->save($user);

        self::assertSame(
            1,
            $this->models
                ->query(User::class)
                ->count()
        );
    }

    public function testRefreshesModel(): void
    {
        $user = $this->createUser();

        $this->database->table('users')
            ->where('id', '=', 1)
            ->update([
                'name' => 'Externally Updated',
            ]);

        $this->models->refresh($user);

        self::assertSame(
            'Externally Updated',
            $user->getAttribute('name')
        );

        self::assertFalse($user->isDirty());
    }

    public function testDeletesModel(): void
    {
        $user = $this->createUser();

        $this->models->delete($user);

        self::assertSame(
            ModelState::Deleted,
            $user->state()
        );

        self::assertFalse($user->exists());

        self::assertFalse(
            $this->models
                ->query(User::class)
                ->exists()
        );
    }

    public function testRejectsSavingDeletedModel(): void
    {
        $user = $this->createUser();

        $this->models->delete($user);

        $this->expectException(
            ModelException::class
        );

        $this->models->save($user);
    }

    public function testSupportsAssignedStringPrimaryKey(): void
    {
        $role = $this->models->create(
            Role::class,
            [
                'code' => 'member',
                'name' => 'Member',
            ]
        );

        self::assertSame(
            'member',
            $role->key()
        );

        self::assertSame(
            'Member',
            $this->models
                ->query(Role::class)
                ->findOrFail('member')
                ->getAttribute('name')
        );
    }

    public function testSupportsNamedConnection(): void
    {
        $secondary = $this->manager
            ->connection('secondary');

        $this->createSchema($secondary);

        $user = $this->models->create(
            User::class,
            [
                'name' => 'Secondary User',
                'email' => 'second@example.com',
            ],
            'secondary'
        );

        $user->setAttribute(
            'name',
            'Updated Secondary'
        );

        $this->models->save($user);

        self::assertSame(
            0,
            $this->models
                ->query(User::class)
                ->count()
        );

        self::assertSame(
            'Updated Secondary',
            $this->models
                ->query(User::class, 'secondary')
                ->findOrFail(1)
                ->getAttribute('name')
        );
    }

    public function testRejectsChangingModelConnection(): void
    {
        $user = $this->createUser();

        $this->expectException(
            ModelException::class
        );

        $this->models->save(
            $user,
            'secondary'
        );
    }

    public function testFailedInsertPreservesNewModelState(): void
    {
        $this->createUser();

        $user = new User();

        $user->fill([
            'name' => 'Duplicate',
            'email' => 'example@example.com',
        ]);

        try {
            $this->models->save($user);

            self::fail(
                'Duplicate email was accepted.'
            );
        } catch (QueryException) {
            self::assertSame(
                ModelState::New,
                $user->state()
            );

            self::assertNull($user->key());

            self::assertSame(
                0,
                $this->database->transactionLevel()
            );
        }
    }

    public function testFailedUpdatePreservesDirtyState(): void
    {
        $first = $this->createUser(
            'first@example.com'
        );

        $this->createUser(
            'second@example.com'
        );

        $first->setAttribute(
            'email',
            'second@example.com'
        );

        try {
            $this->models->save($first);

            self::fail(
                'Duplicate email was accepted.'
            );
        } catch (QueryException) {
            self::assertTrue(
                $first->isDirty('email')
            );

            self::assertSame(
                'first@example.com',
                $first->getOriginal()['email']
            );
        }
    }

    public function testParticipatesInOuterTransaction(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): never {
                    $this->createUser();

                    throw new RuntimeException(
                        'Outer operation failed.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Outer operation failed.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            0,
            $this->models
                ->query(User::class)
                ->count()
        );

        self::assertSame(
            0,
            $this->database->transactionLevel()
        );
    }

    public function testRejectsUpdateOfMissingRecord(): void
    {
        $user = $this->createUser();

        $this->database->table('users')
            ->where('id', '=', 1)
            ->delete();

        $user->setAttribute(
            'name',
            'Updated'
        );

        $this->expectException(
            ModelNotFoundException::class
        );

        $this->models->save($user);
    }

    public function testRejectsManualTimestampChanges(): void
    {
        $user = $this->createUser();

        $user->setAttribute(
            'created_at',
            '2000-01-01 00:00:00'
        );

        $this->expectException(
            ModelException::class
        );

        $this->models->save($user);
    }
}
