<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Schema;

use Careminate\Database\Connection;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Exception\QueryException;
use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\Contract\SchemaBuilderInterface;
use Careminate\Database\Schema\Exception\SchemaException;
use PHPUnit\Framework\TestCase;

final class SchemaBuilderTest extends TestCase
{
    private Connection $database;

    private SchemaBuilderInterface $schema;

    protected function setUp(): void
    {
        $this->database = new Connection(
            'testing',
            'sqlite',
            new SqliteConnector(),
            ['database' => ':memory:']
        );

        $this->schema = $this->database->schema();
    }

    protected function tearDown(): void
    {
        if (
            $this->database->isConnected()
            && $this->database->pdo()->inTransaction()
        ) {
            $this->database->pdo()->rollBack();
        }

        $this->database->disconnect();
    }

    private function users(): void
    {
        $this->schema->create(
            'users',
            static function (Blueprint $table): void {
                $table->id();

                $table->string('name', 150);

                $table->string('email', 254)
                    ->unique();

                $table->boolean('active')
                    ->default(true);

                $table->timestamps();
            }
        );
    }

    private function insertUser(): string
    {
        return $this->database
            ->table('users')
            ->insertGetId([
                'name' => 'Example User',
                'email' => 'user@example.com',
            ]);
    }

    public function testSchemaCreationIsLazy(): void
    {
        self::assertFalse(
            $this->database->isConnected()
        );
    }

    public function testCompilationDoesNotConnect(): void
    {
        $statements = $this->schema->compileCreate(
            'users',
            static function (Blueprint $table): void {
                $table->id();
            }
        );

        self::assertCount(1, $statements);

        self::assertFalse(
            $this->database->isConnected()
        );
    }

    public function testCreatesTable(): void
    {
        $this->users();

        self::assertTrue(
            $this->schema->hasTable('users')
        );
    }

    public function testDetectsMissingTable(): void
    {
        self::assertFalse(
            $this->schema->hasTable('missing')
        );
    }

    public function testDetectsExistingColumn(): void
    {
        $this->users();

        self::assertTrue(
            $this->schema->hasColumn(
                'users',
                'email'
            )
        );
    }

    public function testDetectsMissingColumn(): void
    {
        $this->users();

        self::assertFalse(
            $this->schema->hasColumn(
                'users',
                'missing'
            )
        );
    }

    public function testReturnsColumnNames(): void
    {
        $this->users();

        self::assertSame(
            [
                'id',
                'name',
                'email',
                'active',
                'created_at',
                'updated_at',
            ],
            $this->schema->columns('users')
        );
    }

    public function testReturnsEmptyColumnsForMissingTable(): void
    {
        self::assertSame(
            [],
            $this->schema->columns('missing')
        );
    }

    public function testDropsTable(): void
    {
        $this->users();

        $this->schema->drop('users');

        self::assertFalse(
            $this->schema->hasTable('users')
        );
    }

    public function testConditionallyDropsMissingTable(): void
    {
        $this->schema->dropIfExists('missing');

        self::assertFalse(
            $this->schema->hasTable('missing')
        );
    }

    public function testRenamesTable(): void
    {
        $this->users();

        $this->schema->rename(
            'users',
            'members'
        );

        self::assertFalse(
            $this->schema->hasTable('users')
        );

        self::assertTrue(
            $this->schema->hasTable('members')
        );
    }

    public function testPreservesRecordsDuringRename(): void
    {
        $this->users();

        $this->insertUser();

        $this->schema->rename(
            'users',
            'members'
        );

        self::assertSame(
            1,
            $this->database
                ->table('members')
                ->count()
        );
    }

    public function testCreatesAutoIncrementIdentifier(): void
    {
        $this->users();

        self::assertSame(
            '1',
            $this->insertUser()
        );
    }

    public function testAppliesBooleanDefault(): void
    {
        $this->users();

        $this->insertUser();

        self::assertSame(
            1,
            $this->database
                ->table('users')
                ->value('active')
        );
    }

    public function testAppliesTimestampDefault(): void
    {
        $this->users();

        $this->insertUser();

        $timestamp = $this->database
            ->table('users')
            ->value('created_at');

        self::assertIsString($timestamp);

        self::assertMatchesRegularExpression(
            '/^[0-9]{4}-[0-9]{2}-[0-9]{2} '
                . '[0-9]{2}:[0-9]{2}:[0-9]{2}$/D',
            $timestamp
        );
    }

    public function testEnforcesUniqueConstraint(): void
    {
        $this->users();

        $this->insertUser();

        $this->expectException(
            QueryException::class
        );

        $this->insertUser();
    }

    public function testEnforcesRequiredColumn(): void
    {
        $this->users();

        $this->expectException(
            QueryException::class
        );

        $this->database->table('users')
            ->insert([
                'email' => 'user@example.com',
            ]);
    }

    public function testEnforcesBooleanConstraint(): void
    {
        $this->users();

        $this->expectException(
            QueryException::class
        );

        $this->database->table('users')
            ->insert([
                'name' => 'Example',
                'email' => 'user@example.com',
                'active' => 5,
            ]);
    }

    public function testEnforcesUnsignedConstraint(): void
    {
        $this->schema->create(
            'inventory',
            static function (Blueprint $table): void {
                $table->id();

                $table->integer('quantity')
                    ->unsigned();
            }
        );

        $this->expectException(
            QueryException::class
        );

        $this->database->table('inventory')
            ->insert([
                'quantity' => -1,
            ]);
    }

    public function testEnforcesForeignKey(): void
    {
        $this->users();

        $this->schema->create(
            'profiles',
            static function (Blueprint $table): void {
                $table->id();

                $table->foreignId('user_id');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users');
            }
        );

        $this->expectException(
            QueryException::class
        );

        $this->database->table('profiles')
            ->insert(['user_id' => 999]);
    }

    public function testCascadesForeignKeyDeletion(): void
    {
        $this->users();

        $id = (int) $this->insertUser();

        $this->schema->create(
            'profiles',
            static function (Blueprint $table): void {
                $table->id();

                $table->foreignId('user_id');

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            }
        );

        $this->database->table('profiles')
            ->insert(['user_id' => $id]);

        $this->database->table('users')
            ->where('id', '=', $id)
            ->delete();

        self::assertSame(
            0,
            $this->database
                ->table('profiles')
                ->count()
        );
    }

    public function testSupportsCallerOwnedTransaction(): void
    {
        $pdo = $this->database->pdo();

        $pdo->beginTransaction();

        $this->users();

        self::assertTrue(
            $pdo->inTransaction()
        );

        $pdo->rollBack();

        self::assertFalse(
            $this->schema->hasTable('users')
        );
    }

    public function testRollsBackFailedIndexCreation(): void
    {
        $this->schema->create(
            'first_table',
            static function (Blueprint $table): void {
                $table->id();

                $table->index(
                    'id',
                    'shared_index'
                );
            }
        );

        try {
            $this->schema->create(
                'second_table',
                static function (Blueprint $table): void {
                    $table->id();

                    $table->index(
                        'id',
                        'shared_index'
                    );
                }
            );

            self::fail(
                'Duplicate index was accepted.'
            );
        } catch (SchemaException) {
            self::assertFalse(
                $this->schema->hasTable(
                    'second_table'
                )
            );

            self::assertTrue(
                $this->schema->hasTable(
                    'first_table'
                )
            );
        }
    }

    public function testRejectsInvalidBlueprintBeforeConnecting(): void
    {
        try {
            $this->schema->create(
                'users',
                static function (Blueprint $table): void {
                    $table->index('missing');
                }
            );

            self::fail(
                'Invalid blueprint was accepted.'
            );
        } catch (SchemaException) {
            self::assertFalse(
                $this->database->isConnected()
            );
        }
    }

    public function testEnforcesCompositePrimaryKey(): void
    {
        $this->schema->create(
            'memberships',
            static function (Blueprint $table): void {
                $table->integer('user_id');
                $table->integer('role_id');

                $table->primary([
                    'user_id',
                    'role_id',
                ]);
            }
        );

        $values = [
            'user_id' => 1,
            'role_id' => 2,
        ];

        $this->database->table('memberships')
            ->insert($values);

        $this->expectException(
            QueryException::class
        );

        $this->database->table('memberships')
            ->insert($values);
    }
}
