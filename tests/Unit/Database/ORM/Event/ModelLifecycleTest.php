<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Event;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\ORM\Event\Exception\ModelEventCancelledException;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Database\ORM\Event\ModelObserver;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\ModelState;
use Careminate\Database\Schema\Blueprint;
use Careminate\Tests\Fixtures\Database\ORM\Event\RecordingObserver;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ModelLifecycleTest extends TestCase
{
    private ConnectionManager $manager;

    private ConnectionInterface $database;

    private ModelManager $models;

    private ModelObserverRegistry $registry;

    private ModelEventDispatcher $events;

    private RecordingObserver $observer;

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
            ],
        ]);

        $this->manager = new ConnectionManager(
            $config
        );

        $this->database = $this->manager
            ->connection();

        $this->registry = new ModelObserverRegistry();

        $this->events = new ModelEventDispatcher(
            $this->registry
        );

        $this->observer = new RecordingObserver();

        $this->registry->observe(
            User::class,
            $this->observer
        );

        $this->models = new ModelManager(
            $this->manager,
            new ModelHydrator($this->events)
        );

        $this->database->schema()->create(
            'users',
            static function (Blueprint $table): void {
                $table->id();

                $table->string('name');

                $table->string('email')->unique();

                $table->boolean('active')
                    ->default(true);

                $table->timestamps();
            }
        );
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    private function createUser(
        string $email = 'example@example.com'
    ): User {
        return $this->models->create(
            User::class,
            [
                'name' => 'Example User',
                'email' => $email,
            ]
        );
    }

    private function userCount(): int
    {
        return $this->database
            ->table('users')
            ->count();
    }

    public function testDispatchesCreationLifecycle(): void
    {
        $user = $this->createUser();

        self::assertSame(
            [
                'saving',
                'creating',
                'created',
                'saved',
            ],
            $this->observer->types()
        );

        self::assertTrue($user->exists());
    }

    public function testDispatchesUpdateLifecycle(): void
    {
        $user = $this->createUser();

        $this->observer->reset();

        $user->setAttribute('name', 'Updated');

        $this->models->save($user);

        self::assertSame(
            [
                'saving',
                'updating',
                'updated',
                'saved',
            ],
            $this->observer->types()
        );
    }

    public function testDispatchesCleanSaveLifecycle(): void
    {
        $user = $this->createUser();

        $this->observer->reset();

        $this->models->save($user);

        self::assertSame(
            ['saving', 'saved'],
            $this->observer->types()
        );
    }

    public function testDispatchesDeletionLifecycle(): void
    {
        $user = $this->createUser();

        $this->observer->reset();

        $this->models->delete($user);

        self::assertSame(
            ['deleting', 'deleted'],
            $this->observer->types()
        );

        self::assertSame(
            ModelState::Deleted,
            $user->state()
        );
    }

    public function testDispatchesRetrievedEvent(): void
    {
        $this->createUser();

        $this->observer->reset();

        $user = $this->models
            ->query(User::class)
            ->findOrFail(1);

        self::assertSame(
            ['retrieved'],
            $this->observer->types()
        );

        self::assertSame(
            $user,
            $this->observer->events()[0]->model
        );
    }

    public function testDoesNotDispatchForMissingRecord(): void
    {
        $this->models
            ->query(User::class)
            ->find(999);

        self::assertSame(
            [],
            $this->observer->types()
        );
    }

    public function testDispatchesCollectionRetrievalEvents(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $this->observer->reset();

        $this->models
            ->query(User::class)
            ->collection();

        self::assertSame(
            ['retrieved', 'retrieved'],
            $this->observer->types()
        );
    }

    public function testDispatchesPaginatedRetrievalEvents(): void
    {
        $this->createUser('first@example.com');

        $this->createUser('second@example.com');

        $this->observer->reset();

        $this->models
            ->query(User::class)
            ->paginate(1, 2);

        self::assertSame(
            ['retrieved'],
            $this->observer->types()
        );
    }

    public function testCapturesUpdateSnapshots(): void
    {
        $user = $this->createUser();

        $this->observer->reset();

        $user->setAttribute('name', 'Updated');

        $this->models->save($user);

        $updated = $this->observer->events()[2];

        self::assertSame(
            ModelEventType::Updated,
            $updated->type
        );

        self::assertSame(
            'Example User',
            $updated->original()['name']
        );

        self::assertSame(
            ['name' => 'Updated'],
            $updated->dirty()
        );

        self::assertFalse($user->isDirty());
    }

    public function testCancelsCreation(): void
    {
        $this->observer->cancelOn =
            ModelEventType::Creating;

        try {
            $this->createUser();

            self::fail('Creation was not cancelled.');
        } catch (ModelEventCancelledException) {
            self::assertSame(0, $this->userCount());

            self::assertSame(
                ['saving', 'creating'],
                $this->observer->types()
            );
        }
    }

    public function testCancelsUpdate(): void
    {
        $user = $this->createUser();

        $user->setAttribute('name', 'Changed');

        $this->observer->cancelOn =
            ModelEventType::Updating;

        try {
            $this->models->save($user);

            self::fail('Update was not cancelled.');
        } catch (ModelEventCancelledException) {
            self::assertTrue(
                $user->isDirty('name')
            );

            self::assertSame(
                'Example User',
                $this->database
                    ->table('users')
                    ->where('id', '=', 1)
                    ->value('name')
            );
        }
    }

    public function testCancelsDeletion(): void
    {
        $user = $this->createUser();

        $this->observer->cancelOn =
            ModelEventType::Deleting;

        try {
            $this->models->delete($user);

            self::fail('Deletion was not cancelled.');
        } catch (ModelEventCancelledException) {
            self::assertTrue($user->exists());

            self::assertSame(
                1,
                $this->userCount()
            );
        }
    }

    public function testSuppressesPersistenceEvents(): void
    {
        $user = $this->events->withoutEvents(
            fn (): User => $this->createUser()
        );

        self::assertTrue($user->exists());

        self::assertSame(
            [],
            $this->observer->types()
        );
    }

    public function testSuppressesRetrievedEvents(): void
    {
        $this->createUser();

        $this->observer->reset();

        $this->events->withoutEvents(
            fn (): User => $this->models
                ->query(User::class)
                ->findOrFail(1)
        );

        self::assertSame(
            [],
            $this->observer->types()
        );
    }

    public function testObserverCanNormalizeAttributes(): void
    {
        $observer = new class () extends ModelObserver {
            public function saving(
                ModelEvent $event
            ): void {
                $event->model->setAttribute(
                    'name',
                    'Normalized'
                );
            }
        };

        $this->registry->observe(
            User::class,
            $observer
        );

        $user = $this->createUser();

        self::assertSame(
            'Normalized',
            $user->getAttribute('name')
        );

        self::assertSame(
            'Normalized',
            $this->database
                ->table('users')
                ->value('name')
        );
    }

    public function testDoesNotDispatchSuccessEventsAfterFailedInsert(): void
    {
        $this->createUser();

        $this->observer->reset();

        try {
            $this->createUser();

            self::fail(
                'Duplicate record was accepted.'
            );
        } catch (QueryException) {
            self::assertSame(
                ['saving', 'creating'],
                $this->observer->types()
            );

            self::assertSame(1, $this->userCount());

            self::assertSame(
                0,
                $this->database->transactionLevel()
            );
        }
    }

    public function testPostPersistenceFailureDoesNotUndoCommittedInsert(): void
    {
        $observer = new class () extends ModelObserver {
            public function created(
                ModelEvent $event
            ): void {
                throw new RuntimeException(
                    'Observer failure.'
                );
            }
        };

        $this->registry->observe(
            User::class,
            $observer
        );

        $user = new User();

        $user->fill([
            'name' => 'Example',
            'email' => 'example@example.com',
        ]);

        try {
            $this->models->save($user);

            self::fail(
                'Observer failure was not propagated.'
            );
        } catch (ModelEventException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );

            self::assertTrue($user->exists());

            self::assertSame(1, $this->userCount());

            self::assertSame(
                ['saving', 'creating', 'created'],
                $this->observer->types()
            );
        }
    }

    public function testOuterRollbackCanReverseCreatedRecord(): void
    {
        try {
            $this->database->transaction(
                function (
                    ConnectionInterface $database
                ): never {
                    $this->createUser();

                    throw new RuntimeException(
                        'Outer failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Outer failure.',
                $exception->getMessage()
            );
        }

        self::assertSame(0, $this->userCount());

        self::assertSame(
            [
                'saving',
                'creating',
                'created',
                'saved',
            ],
            $this->observer->types()
        );
    }

    public function testRejectsRecursiveSaveFromObserver(): void
    {
        $observer = new class (
            $this->models
        ) extends ModelObserver {
            public function __construct(
                private readonly ModelManager $models
            ) {
            }

            public function saving(
                ModelEvent $event
            ): void {
                $this->models->save(
                    $event->model
                );
            }
        };

        $this->registry->observe(
            User::class,
            $observer
        );

        try {
            $this->createUser();

            self::fail(
                'Recursive save was accepted.'
            );
        } catch (ModelEventException) {
            self::assertSame(0, $this->userCount());
        }
    }

    //        public function testDispatchesCollectionRetrievalEvents(): void
    // {
    //     $this->createUser('first@example.com');

    //     $this->createUser('second@example.com');

    //     $this->observer->reset();

    //     $this->models
    //         ->query(User::class)
    //         ->collection();

    //     self::assertSame(
    //         ['retrieved', 'retrieved'],
    //         $this->observer->types()
    //     );
    // }

    // public function testDispatchesPaginatedRetrievalEvents(): void
    // {
    //     $this->createUser('first@example.com');

    //     $this->createUser('second@example.com');

    //     $this->observer->reset();

    //     $this->models
    //         ->query(User::class)
    //         ->paginate(1, 2);

    //     self::assertSame(
    //         ['retrieved'],
    //         $this->observer->types()
    //     );
    // }

}
