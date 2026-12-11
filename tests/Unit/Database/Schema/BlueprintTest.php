<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Schema;

use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\ColumnType;
use Careminate\Database\Schema\Exception\SchemaException;
use Careminate\Database\Schema\Identifier;
use PHPUnit\Framework\TestCase;

final class BlueprintTest extends TestCase
{
    public function testDefinesIdentifier(): void
    {
        $blueprint = new Blueprint('users');

        $column = $blueprint->id();

        self::assertSame('id', $column->name);
        self::assertSame(
            ColumnType::BigInteger,
            $column->type
        );
        self::assertTrue($column->isUnsigned());
        self::assertTrue($column->isPrimary());
        self::assertTrue($column->isAutoIncrement());
    }

    public function testDefinesStringColumn(): void
    {
        $blueprint = new Blueprint('users');

        $column = $blueprint->string('name', 150);

        self::assertSame(
            ColumnType::String,
            $column->type
        );

        self::assertSame(150, $column->length);
        self::assertFalse($column->isNullable());
    }

    public function testDefinesNullableColumn(): void
    {
        $blueprint = new Blueprint('users');

        $column = $blueprint->text('biography')
            ->nullable();

        self::assertTrue($column->isNullable());
    }

    public function testDefinesLiteralDefault(): void
    {
        $column = new Blueprint('users')
            ->boolean('active')
            ->default(true);

        self::assertTrue($column->hasDefault());
        self::assertTrue($column->defaultValue());
    }

    public function testDistinguishesNullDefault(): void
    {
        $column = new Blueprint('users')
            ->string('email')
            ->nullable();

        self::assertFalse($column->hasDefault());

        $column->default(null);

        self::assertTrue($column->hasDefault());
        self::assertNull($column->defaultValue());
    }

    public function testDefinesTimestampColumns(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->timestamps();

        $columns = $blueprint->columns();

        self::assertCount(2, $columns);

        self::assertSame(
            'created_at',
            $columns[0]->name
        );

        self::assertSame(
            'updated_at',
            $columns[1]->name
        );

        self::assertTrue(
            $columns[0]->usesCurrentTimestamp()
        );

        self::assertTrue(
            $columns[1]->usesCurrentTimestamp()
        );
    }

    public function testDefinesCompositePrimaryKey(): void
    {
        $blueprint = new Blueprint('memberships');

        $blueprint->foreignId('user_id');
        $blueprint->foreignId('role_id');

        $blueprint->primary([
            'user_id',
            'role_id',
        ]);

        $blueprint->validate();

        self::assertSame(
            ['user_id', 'role_id'],
            $blueprint->primaryColumns()
        );
    }

    public function testDefinesUniqueIndex(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->string('email')
            ->unique();

        $indexes = $blueprint->indexes();

        self::assertCount(1, $indexes);
        self::assertTrue($indexes[0]->unique);

        self::assertSame(
            'users_email_unique',
            $indexes[0]->name
        );
    }

    public function testDefinesCompositeIndex(): void
    {
        $blueprint = new Blueprint('profiles');

        $blueprint->string('city');
        $blueprint->string('country');

        $index = $blueprint->index([
            'city',
            'country',
        ]);

        self::assertSame(
            ['city', 'country'],
            $index->columns
        );

        self::assertFalse($index->unique);
    }

    public function testDefinesForeignKey(): void
    {
        $blueprint = new Blueprint('profiles');

        $blueprint->foreignId('user_id');

        $foreign = $blueprint
            ->foreign('user_id')
            ->references('id')
            ->on('users')
            ->cascadeOnDelete();

        $blueprint->validate();

        self::assertSame(
            'users',
            $foreign->referencedTable()
        );

        self::assertSame(
            ['id'],
            $foreign->referencedColumns()
        );

        self::assertSame(
            'CASCADE',
            $foreign->deleteAction()
        );
    }

    public function testRejectsEmptyBlueprint(): void
    {
        $this->expectException(
            SchemaException::class
        );

        new Blueprint('users')->validate();
    }

    public function testRejectsDuplicateColumns(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->string('email');

        $this->expectException(
            SchemaException::class
        );

        $blueprint->string('EMAIL');
    }

    public function testRejectsInvalidIdentifier(): void
    {
        $this->expectException(
            SchemaException::class
        );

        new Blueprint('invalid table');
    }

    public function testRejectsInvalidStringLength(): void
    {
        $this->expectException(
            SchemaException::class
        );

        new Blueprint('users')->string(
            'name',
            0
        );
    }

    public function testRejectsInvalidDecimalScale(): void
    {
        $this->expectException(
            SchemaException::class
        );

        new Blueprint('products')->decimal(
            'price',
            5,
            6
        );
    }

    public function testRejectsNullablePrimaryKey(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->id()->nullable();

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsMultipleAutoIncrementColumns(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->id();
        $blueprint->id('secondary_id');

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsUnknownIndexColumn(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->id();
        $blueprint->index('missing');

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsNullDefaultOnRequiredColumn(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->string('name')->default(null);

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsIncompleteForeignKey(): void
    {
        $blueprint = new Blueprint('profiles');

        $blueprint->foreignId('user_id');

        $blueprint->foreign('user_id')
            ->references('id');

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsInvalidForeignKeyAction(): void
    {
        $blueprint = new Blueprint('profiles');

        $blueprint->foreignId('user_id');

        $this->expectException(
            SchemaException::class
        );

        $blueprint->foreign('user_id')
            ->onDelete('SET DEFAULT');
    }

    public function testRejectsSetNullOnRequiredForeignKey(): void
    {
        $blueprint = new Blueprint('profiles');

        $blueprint->foreignId('user_id');

        $blueprint->foreign('user_id')
            ->references('id')
            ->on('users')
            ->nullOnDelete();

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testRejectsDuplicateConstraintNames(): void
    {
        $blueprint = new Blueprint('users');

        $blueprint->string('name');
        $blueprint->string('email');

        $blueprint->index(
            'name',
            'users_lookup'
        );

        $blueprint->index(
            'email',
            'users_lookup'
        );

        $this->expectException(
            SchemaException::class
        );

        $blueprint->validate();
    }

    public function testShortensGeneratedIdentifiers(): void
    {
        $table = str_repeat('a', 60);
        $columns = [str_repeat('b', 60)];

        $name = Identifier::generated(
            $table,
            $columns,
            'index'
        );

        self::assertSame(64, strlen($name));

        self::assertSame(
            $name,
            Identifier::generated(
                $table,
                $columns,
                'index'
            )
        );
    }

    public function testRejectsOversizedIdentifier(): void
    {
        $this->expectException(
            SchemaException::class
        );

        Identifier::validate(
            str_repeat('a', 65)
        );
    }
}
