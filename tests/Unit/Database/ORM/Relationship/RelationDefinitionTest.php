<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Relationship;

use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\ORM\Relationship\RelationDefinition;
use Careminate\Database\ORM\Relationship\RelationType;
use Careminate\Database\Schema\Exception\SchemaException;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Profile;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\Role;
use Careminate\Tests\Fixtures\Database\ORM\Relationship\User;
use PHPUnit\Framework\TestCase;

final class RelationDefinitionTest extends TestCase
{
    public function testDefinesHasOne(): void
    {
        $relation = RelationDefinition::hasOne(
            Profile::class,
            'user_id'
        );

        self::assertSame(
            RelationType::HasOne,
            $relation->type
        );

        self::assertSame('id', $relation->parentKey);

        self::assertSame(
            'user_id',
            $relation->relatedKey
        );
    }

    public function testDefinesHasMany(): void
    {
        $relation = RelationDefinition::hasMany(
            Profile::class,
            'owner_id',
            'uuid'
        );

        self::assertSame(
            RelationType::HasMany,
            $relation->type
        );

        self::assertSame('uuid', $relation->parentKey);

        self::assertSame(
            'owner_id',
            $relation->relatedKey
        );
    }

    public function testDefinesBelongsTo(): void
    {
        $relation = RelationDefinition::belongsTo(
            User::class,
            'user_id'
        );

        self::assertSame(
            RelationType::BelongsTo,
            $relation->type
        );

        self::assertSame(
            'user_id',
            $relation->parentKey
        );

        self::assertSame('id', $relation->relatedKey);
    }

    public function testDefinesPivotRelationship(): void
    {
        $relation = RelationDefinition::belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'role_id'
        );

        self::assertSame(
            RelationType::BelongsToMany,
            $relation->type
        );

        self::assertSame(
            [
                'table' => 'role_user',
                'parent' => 'user_id',
                'related' => 'role_id',
            ],
            $relation->pivot()
        );
    }

    public function testRejectsInvalidIdentifier(): void
    {
        $this->expectException(
            SchemaException::class
        );

        RelationDefinition::hasOne(
            Profile::class,
            'invalid key'
        );
    }

    public function testRejectsIdenticalPivotKeys(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        RelationDefinition::belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'user_id'
        );
    }

    public function testRejectsMissingPivotDefinition(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        RelationDefinition::hasOne(
            Profile::class,
            'user_id'
        )->pivot();
    }

    public function testDistinguishesCardinality(): void
    {
        self::assertFalse(
            RelationType::HasOne->isMany()
        );

        self::assertFalse(
            RelationType::BelongsTo->isMany()
        );

        self::assertTrue(
            RelationType::HasMany->isMany()
        );

        self::assertTrue(
            RelationType::BelongsToMany->isMany()
        );
    }
}
