<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Config;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Config\Repository;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RepositoryTest extends TestCase
{
    public function testImplementsRepositoryContract(): void
    {
        self::assertInstanceOf(
            RepositoryInterface::class,
            new Repository()
        );
    }

    public function testRepositoryIsInitiallyEmpty(): void
    {
        $repository = new Repository();

        self::assertSame([], $repository->all());
    }

    public function testAcceptsInitialConfiguration(): void
    {
        $items = [
            'app' => [
                'name' => 'Careminate',
                'debug' => false,
            ],
        ];

        $repository = new Repository($items);

        self::assertSame($items, $repository->all());
    }

    public function testRetrievesTopLevelValue(): void
    {
        $repository = new Repository([
            'name' => 'Careminate',
        ]);

        self::assertSame(
            'Careminate',
            $repository->get('name')
        );
    }

    public function testRetrievesNestedValue(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Careminate',
            ],
        ]);

        self::assertSame(
            'Careminate',
            $repository->get('app.name')
        );
    }

    public function testRetrievesDeeplyNestedValue(): void
    {
        $repository = new Repository([
            'database' => [
                'connections' => [
                    'mysql' => [
                        'host' => 'localhost',
                    ],
                ],
            ],
        ]);

        self::assertSame(
            'localhost',
            $repository->get(
                'database.connections.mysql.host'
            )
        );
    }

    public function testReturnsNullForMissingKey(): void
    {
        $repository = new Repository();

        self::assertNull(
            $repository->get('missing')
        );
    }

    public function testReturnsDefaultForMissingKey(): void
    {
        $repository = new Repository();

        self::assertSame(
            'default',
            $repository->get(
                'missing',
                'default'
            )
        );
    }

    public function testReturnsDefaultForMissingNestedKey(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Careminate',
            ],
        ]);

        self::assertFalse(
            $repository->get(
                'app.debug',
                false
            )
        );
    }

    public function testExplicitNullDoesNotReturnDefault(): void
    {
        $repository = new Repository([
            'value' => null,
        ]);

        self::assertNull(
            $repository->get(
                'value',
                'default'
            )
        );
    }

    public function testHasRecognizesNullValues(): void
    {
        $repository = new Repository([
            'value' => null,
        ]);

        self::assertTrue(
            $repository->has('value')
        );
    }

    public function testHasRecognizesNestedValues(): void
    {
        $repository = new Repository([
            'app' => [
                'debug' => false,
            ],
        ]);

        self::assertTrue(
            $repository->has('app.debug')
        );
    }

    public function testHasRejectsMissingKeys(): void
    {
        $repository = new Repository();

        self::assertFalse(
            $repository->has('missing')
        );
    }

    public function testScalarCannotBeTraversed(): void
    {
        $repository = new Repository([
            'app' => 'Careminate',
        ]);

        self::assertFalse(
            $repository->has('app.name')
        );

        self::assertSame(
            'default',
            $repository->get(
                'app.name',
                'default'
            )
        );
    }

    public function testSetsTopLevelValue(): void
    {
        $repository = new Repository();

        $repository->set(
            'name',
            'Careminate'
        );

        self::assertSame(
            'Careminate',
            $repository->get('name')
        );
    }

    public function testCreatesNestedConfiguration(): void
    {
        $repository = new Repository();

        $repository->set(
            'app.name',
            'Careminate'
        );

        self::assertSame(
            [
                'app' => [
                    'name' => 'Careminate',
                ],
            ],
            $repository->all()
        );
    }

    public function testSetsDeeplyNestedValue(): void
    {
        $repository = new Repository();

        $repository->set(
            'database.connections.mysql.host',
            'localhost'
        );

        self::assertSame(
            'localhost',
            $repository->get(
                'database.connections.mysql.host'
            )
        );
    }

    public function testReplacesExistingValue(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Original',
            ],
        ]);

        $repository->set(
            'app.name',
            'Careminate'
        );

        self::assertSame(
            'Careminate',
            $repository->get('app.name')
        );
    }

    public function testSettingValuePreservesSiblingValues(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Original',
                'debug' => false,
            ],
        ]);

        $repository->set(
            'app.name',
            'Careminate'
        );

        self::assertSame(
            'Careminate',
            $repository->get('app.name')
        );

        self::assertFalse(
            $repository->get('app.debug')
        );
    }

    public function testNestedMutationReplacesScalarParent(): void
    {
        $repository = new Repository([
            'app' => 'Original',
        ]);

        $repository->set(
            'app.name',
            'Careminate'
        );

        self::assertSame(
            [
                'name' => 'Careminate',
            ],
            $repository->get('app')
        );
    }

    public function testReplacesEntireConfigurationSection(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Original',
                'debug' => true,
            ],
        ]);

        $repository->set(
            'app',
            [
                'name' => 'Careminate',
            ]
        );

        self::assertSame(
            [
                'name' => 'Careminate',
            ],
            $repository->get('app')
        );

        self::assertFalse(
            $repository->has('app.debug')
        );
    }

    public function testForgetsTopLevelValue(): void
    {
        $repository = new Repository([
            'name' => 'Careminate',
        ]);

        $repository->forget('name');

        self::assertFalse(
            $repository->has('name')
        );

        self::assertSame([], $repository->all());
    }

    public function testForgetsNestedValue(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Careminate',
                'debug' => true,
            ],
        ]);

        $repository->forget('app.debug');

        self::assertFalse(
            $repository->has('app.debug')
        );

        self::assertSame(
            'Careminate',
            $repository->get('app.name')
        );
    }

    public function testForgettingMissingValueDoesNotMutateRepository(): void
    {
        $items = [
            'app' => [
                'name' => 'Careminate',
            ],
        ];

        $repository = new Repository($items);

        $repository->forget('missing');
        $repository->forget('app.missing');
        $repository->forget('missing.nested');

        self::assertSame(
            $items,
            $repository->all()
        );
    }

    public function testForgettingBelowScalarDoesNotMutateRepository(): void
    {
        $items = [
            'app' => 'Careminate',
        ];

        $repository = new Repository($items);

        $repository->forget('app.name');

        self::assertSame(
            $items,
            $repository->all()
        );
    }

    public function testForgetPreservesEmptyParentArray(): void
    {
        $repository = new Repository([
            'app' => [
                'name' => 'Careminate',
            ],
        ]);

        $repository->forget('app.name');

        self::assertSame(
            [
                'app' => [],
            ],
            $repository->all()
        );
    }

    public function testRejectsEmptyGetKey(): void
    {
        $repository = new Repository();

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->get('');
    }

    public function testRejectsEmptyHasKey(): void
    {
        $repository = new Repository();

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->has('');
    }

    public function testRejectsInvalidSetKey(): void
    {
        $repository = new Repository();

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->set(
            'app..name',
            'Careminate'
        );
    }

    public function testRejectsInvalidForgetKey(): void
    {
        $repository = new Repository();

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->forget('app.');
    }

    public function testRepositoriesAreIsolated(): void
    {
        $first = new Repository();
        $second = new Repository();

        $first->set(
            'app.name',
            'Careminate'
        );

        self::assertTrue(
            $first->has('app.name')
        );

        self::assertFalse(
            $second->has('app.name')
        );
    }
}
