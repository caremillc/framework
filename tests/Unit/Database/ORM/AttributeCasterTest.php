<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\AttributeCaster;
use Careminate\Database\ORM\Exception\ModelException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AttributeCasterTest extends TestCase
{
    /**
     * @return iterable<string, array{
     *     mixed,
     *     AttributeCast|null,
     *     string|int|float|bool|null
     * }>
     */
    public static function validValues(): iterable
    {
        yield 'integer string' => [
            '42',
            AttributeCast::Integer,
            42,
        ];

        yield 'integer value' => [
            42,
            AttributeCast::Integer,
            42,
        ];

        yield 'float string' => [
            '12.5',
            AttributeCast::Float,
            12.5,
        ];

        yield 'boolean true' => [
            '1',
            AttributeCast::Boolean,
            true,
        ];

        yield 'boolean false' => [
            '0',
            AttributeCast::Boolean,
            false,
        ];

        yield 'integer to string' => [
            42,
            AttributeCast::String,
            '42',
        ];

        yield 'null preserved' => [
            null,
            AttributeCast::Integer,
            null,
        ];

        yield 'uncast string' => [
            'Example',
            null,
            'Example',
        ];

        yield 'uncast boolean' => [
            false,
            null,
            false,
        ];
    }

    #[DataProvider('validValues')]
    public function testCastsValidValues(
        mixed $value,
        ?AttributeCast $cast,
        string|int|float|bool|null $expected
    ): void {
        self::assertSame(
            $expected,
            AttributeCaster::cast(
                $value,
                $cast
            )
        );
    }

    /**
     * @return iterable<string, array{
     *     mixed,
     *     AttributeCast|null
     * }>
     */
    public static function invalidValues(): iterable
    {
        yield 'invalid integer' => [
            'abc',
            AttributeCast::Integer,
        ];

        yield 'fractional integer' => [
            1.5,
            AttributeCast::Integer,
        ];

        yield 'invalid boolean' => [
            'yes',
            AttributeCast::Boolean,
        ];

        yield 'invalid boolean integer' => [
            2,
            AttributeCast::Boolean,
        ];

        yield 'infinite float' => [
            INF,
            AttributeCast::Float,
        ];

        yield 'invalid float string' => [
            'invalid',
            AttributeCast::Float,
        ];

        yield 'array' => [
            [],
            null,
        ];

        yield 'object' => [
            new \stdClass(),
            AttributeCast::String,
        ];

        yield 'uncast nonfinite float' => [
            NAN,
            null,
        ];
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(
        mixed $value,
        ?AttributeCast $cast
    ): void {
        $this->expectException(
            ModelException::class
        );

        AttributeCaster::cast(
            $value,
            $cast
        );
    }
}
