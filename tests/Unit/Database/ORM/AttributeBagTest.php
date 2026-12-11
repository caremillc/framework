<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM;

use Careminate\Database\ORM\AttributeBag;
use PHPUnit\Framework\TestCase;

final class AttributeBagTest extends TestCase
{
    public function testStartsEmpty(): void
    {
        $bag = new AttributeBag();

        self::assertSame([], $bag->all());
        self::assertSame([], $bag->original());
        self::assertFalse($bag->isDirty());
    }

    public function testStoresAttribute(): void
    {
        $bag = new AttributeBag();

        $bag->set('name', 'Example');

        self::assertSame(
            'Example',
            $bag->get('name')
        );
    }

    public function testDistinguishesMissingAndNull(): void
    {
        $bag = new AttributeBag();

        $bag->set('email', null);

        self::assertTrue($bag->has('email'));

        self::assertFalse($bag->has('missing'));
    }

    public function testNewAttributeIsDirty(): void
    {
        $bag = new AttributeBag();

        $bag->set('name', 'Example');

        self::assertTrue(
            $bag->isDirty('name')
        );

        self::assertSame(
            ['name' => 'Example'],
            $bag->dirty()
        );
    }

    public function testSynchronizesOriginalAttributes(): void
    {
        $bag = new AttributeBag();

        $bag->set('name', 'Example');

        $bag->syncOriginal();

        self::assertSame(
            ['name' => 'Example'],
            $bag->original()
        );

        self::assertFalse($bag->isDirty());
    }

    public function testDetectsChangedAttribute(): void
    {
        $bag = new AttributeBag();

        $bag->replace([
            'name' => 'Original',
        ]);

        $bag->set('name', 'Updated');

        self::assertSame(
            ['name' => 'Updated'],
            $bag->dirty()
        );

        self::assertSame(
            ['name' => 'Original'],
            $bag->original()
        );
    }

    public function testRestoredAttributeIsNotDirty(): void
    {
        $bag = new AttributeBag();

        $bag->replace([
            'name' => 'Original',
        ]);

        $bag->set('name', 'Updated');

        $bag->set('name', 'Original');

        self::assertFalse($bag->isDirty());
    }

    public function testDetectsStrictTypeChanges(): void
    {
        $bag = new AttributeBag();

        $bag->replace([
            'active' => 1,
        ]);

        $bag->set('active', true);

        self::assertTrue($bag->isDirty());
    }

    public function testReplaceRemovesOldAttributes(): void
    {
        $bag = new AttributeBag();

        $bag->replace([
            'name' => 'Original',
            'email' => 'example@example.com',
        ]);

        $bag->replace([
            'name' => 'Updated',
        ]);

        self::assertFalse($bag->has('email'));

        self::assertFalse($bag->isDirty());
    }
}
