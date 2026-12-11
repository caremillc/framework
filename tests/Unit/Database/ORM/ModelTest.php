<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\ORM\Exception\MassAssignmentException;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelState;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;

final class ModelTest extends TestCase
{
    private function hydrated(): User
    {
        $database = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        return new ModelHydrator()->hydrate(
            User::class,
            [
                'id' => '42',
                'name' => 'Example',
                'email' => 'example@example.com',
                'active' => '1',
                'secret' => 'hidden-value',
            ],
            $database
        );
    }

    public function testNewModelIsNotPersisted(): void
    {
        $user = new User();

        self::assertSame(
            ModelState::New,
            $user->state()
        );

        self::assertFalse($user->exists());
    }

    public function testFillsApprovedAttributes(): void
    {
        $user = new User();

        $user->fill([
            'name' => 'Example',
            'email' => 'example@example.com',
        ]);

        self::assertSame(
            'Example',
            $user->getAttribute('name')
        );
    }

    public function testRejectsMassAssignment(): void
    {
        $this->expectException(
            MassAssignmentException::class
        );

        new User()->fill([
            'secret' => 'not-allowed',
        ]);
    }

    public function testMassAssignmentIsAtomic(): void
    {
        $user = new User();

        try {
            $user->fill([
                'name' => 'Example',
                'secret' => 'not-allowed',
            ]);

            self::fail(
                'Mass assignment was accepted.'
            );
        } catch (MassAssignmentException) {
            self::assertSame(
                [],
                $user->getAttributes()
            );
        }
    }

    public function testHydratesPersistedModel(): void
    {
        $user = $this->hydrated();

        self::assertTrue($user->exists());

        self::assertSame(
            ModelState::Persisted,
            $user->state()
        );

        self::assertSame(42, $user->key());
    }

    public function testHydrationAppliesAttributeCasts(): void
    {
        $user = $this->hydrated();

        self::assertSame(
            true,
            $user->getAttribute('active')
        );
    }

    public function testHydrationSynchronizesOriginal(): void
    {
        $user = $this->hydrated();

        self::assertFalse($user->isDirty());

        self::assertSame(
            $user->getAttributes(),
            $user->getOriginal()
        );
    }

    public function testDetectsDirtyModel(): void
    {
        $user = $this->hydrated();

        $user->setAttribute(
            'name',
            'Updated'
        );

        self::assertTrue(
            $user->isDirty('name')
        );

        self::assertSame(
            ['name' => 'Updated'],
            $user->getDirty()
        );
    }

    public function testEquivalentCastsAreNotDirty(): void
    {
        $user = $this->hydrated();

        $user->setAttribute(
            'active',
            1
        );

        self::assertFalse(
            $user->isDirty('active')
        );
    }

    public function testRejectsPrimaryKeyMutation(): void
    {
        $user = $this->hydrated();

        $this->expectException(
            ModelException::class
        );

        $user->setAttribute('id', 43);
    }

    public function testAllowsSamePrimaryKey(): void
    {
        $user = $this->hydrated();

        $user->setAttribute('id', '42');

        self::assertFalse($user->isDirty());
    }

    public function testHidesAttributesFromArray(): void
    {
        $user = $this->hydrated();

        self::assertArrayNotHasKey(
            'secret',
            $user->toArray()
        );

        self::assertArrayHasKey(
            'secret',
            $user->getAttributes()
        );
    }

    public function testHidesAttributesFromJson(): void
    {
        $json = json_encode(
            $this->hydrated(),
            JSON_THROW_ON_ERROR
        );

        self::assertStringNotContainsString(
            'hidden-value',
            $json
        );
    }

    public function testDeletedModelCannotBeModified(): void
    {
        $user = $this->hydrated();

        $user->markDeleted();

        $this->expectException(
            ModelException::class
        );

        $user->setAttribute(
            'name',
            'Updated'
        );
    }
}
