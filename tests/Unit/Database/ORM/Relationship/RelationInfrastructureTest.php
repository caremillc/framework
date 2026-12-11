<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Relationship;

use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\ORM\Relationship\RelationBag;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\Schema\Exception\SchemaException;
use PHPUnit\Framework\TestCase;

final class RelationInfrastructureTest extends TestCase
{
    public function testDistinguishesNullFromUnloaded(): void
    {
        $bag = new RelationBag();

        self::assertFalse($bag->has('profile'));

        $bag->set('profile', null);

        self::assertTrue($bag->has('profile'));

        self::assertNull($bag->get('profile'));
    }

    public function testCachesEmptyCollection(): void
    {
        $bag = new RelationBag();

        $bag->set('posts', []);

        self::assertTrue($bag->has('posts'));

        self::assertSame([], $bag->get('posts'));
    }

    public function testRejectsUnloadedValue(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        new RelationBag()->get('profile');
    }

    public function testClearsAllRelations(): void
    {
        $bag = new RelationBag();

        $bag->set('profile', null);

        $bag->set('roles', []);

        $bag->clear();

        self::assertSame([], $bag->all());
    }

    public function testParsesNestedPaths(): void
    {
        self::assertSame(
            [
                'profile' => [
                    'user' => [],
                ],

                'roles' => [],
            ],
            RelationManager::parsePaths([
                'profile',
                'profile.user',
                'roles',
            ])
        );
    }

    public function testDeduplicatesRelationshipPaths(): void
    {
        self::assertSame(
            ['profile' => []],
            RelationManager::parsePaths([
                'profile',
                'profile',
            ])
        );
    }

    public function testRejectsEmptyPathSegment(): void
    {
        $this->expectException(
            SchemaException::class
        );

        RelationManager::parsePaths(
            'profile..user'
        );
    }

    public function testRejectsExcessiveNesting(): void
    {
        $this->expectException(
            RelationshipException::class
        );

        RelationManager::parsePaths(
            implode('.', array_fill(0, 9, 'user'))
        );
    }
}
