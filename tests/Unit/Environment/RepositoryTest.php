<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Environment;

use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Repository;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RepositoryTest extends TestCase
{
    public function testImplementsContract(): void
    {
        self::assertInstanceOf(
            RepositoryInterface::class,
            new Repository()
        );
    }

    public function testRetrievesEnvironmentVariable(): void
    {
        $repository = new Repository([
            'APP_NAME' => 'Careminate',
        ]);

        self::assertSame(
            'Careminate',
            $repository->get('APP_NAME')
        );
    }

    public function testRecognizesExistingVariable(): void
    {
        $repository = new Repository([
            'APP_NAME' => 'Careminate',
        ]);

        self::assertTrue(
            $repository->has('APP_NAME')
        );
    }

    public function testRecognizesMissingVariable(): void
    {
        $repository = new Repository();

        self::assertFalse(
            $repository->has('APP_NAME')
        );
    }

    public function testMissingVariableReturnsNull(): void
    {
        $repository = new Repository();

        self::assertNull(
            $repository->get('APP_NAME')
        );
    }

    public function testMissingVariableReturnsDefault(): void
    {
        $repository = new Repository();

        self::assertSame(
            'Careminate',
            $repository->get(
                'APP_NAME',
                'Careminate'
            )
        );
    }

    public function testEmptyStringIsPreserved(): void
    {
        $repository = new Repository([
            'APP_NAME' => '',
        ]);

        self::assertTrue(
            $repository->has('APP_NAME')
        );

        self::assertSame(
            '',
            $repository->get(
                'APP_NAME',
                'Careminate'
            )
        );
    }

    public function testNullValueUsesDefault(): void
    {
        $repository = new Repository([
            'APP_NAME' => null,
        ]);

        self::assertFalse(
            $repository->has('APP_NAME')
        );

        self::assertSame(
            'Careminate',
            $repository->get(
                'APP_NAME',
                'Careminate'
            )
        );
    }

    public function testRetrievesTrueBoolean(): void
    {
        $repository = new Repository([
            'APP_DEBUG' => 'true',
        ]);

        self::assertTrue(
            $repository->boolean('APP_DEBUG')
        );
    }

    public function testRetrievesFalseBoolean(): void
    {
        $repository = new Repository([
            'APP_DEBUG' => 'false',
        ]);

        self::assertFalse(
            $repository->boolean(
                'APP_DEBUG',
                true
            )
        );
    }

    public function testSupportsNumericBooleanValues(): void
    {
        $repository = new Repository([
            'ENABLED' => '1',
            'DISABLED' => '0',
        ]);

        self::assertTrue(
            $repository->boolean('ENABLED')
        );

        self::assertFalse(
            $repository->boolean('DISABLED')
        );
    }

    public function testMissingBooleanReturnsDefault(): void
    {
        $repository = new Repository();

        self::assertTrue(
            $repository->boolean(
                'APP_DEBUG',
                true
            )
        );
    }

    public function testRejectsInvalidBoolean(): void
    {
        $repository = new Repository([
            'APP_DEBUG' => 'invalid',
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->boolean('APP_DEBUG');
    }

    public function testRetrievesInteger(): void
    {
        $repository = new Repository([
            'APP_PORT' => '8000',
        ]);

        self::assertSame(
            8000,
            $repository->integer('APP_PORT')
        );
    }

    public function testPreservesZeroInteger(): void
    {
        $repository = new Repository([
            'VALUE' => '0',
        ]);

        self::assertSame(
            0,
            $repository->integer('VALUE', 100)
        );
    }

    public function testMissingIntegerReturnsDefault(): void
    {
        $repository = new Repository();

        self::assertSame(
            8000,
            $repository->integer(
                'APP_PORT',
                8000
            )
        );
    }

    public function testRejectsInvalidInteger(): void
    {
        $repository = new Repository([
            'APP_PORT' => 'invalid',
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->integer('APP_PORT');
    }

    public function testRejectsInvalidEnvironmentKey(): void
    {
        $repository = new Repository();

        $this->expectException(
            InvalidArgumentException::class
        );

        $repository->get('app.name');
    }

    public function testRepositoriesAreIsolated(): void
    {
        $first = new Repository([
            'APP_NAME' => 'First',
        ]);

        $second = new Repository([
            'APP_NAME' => 'Second',
        ]);

        self::assertSame(
            'First',
            $first->get('APP_NAME')
        );

        self::assertSame(
            'Second',
            $second->get('APP_NAME')
        );
    }
}
