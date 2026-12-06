<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database;

use Careminate\Database\Parameter;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

final class ParameterTest extends TestCase
{
    public function testCreatesIntegerParameter(): void
    {
        $parameter = Parameter::from(42);

        self::assertSame(42, $parameter->value);
        self::assertSame(PDO::PARAM_INT, $parameter->type);
    }

    public function testCreatesStringParameter(): void
    {
        $parameter = Parameter::from('Careminate');

        self::assertSame('Careminate', $parameter->value);
        self::assertSame(PDO::PARAM_STR, $parameter->type);
    }

    public function testCreatesBooleanParameter(): void
    {
        $parameter = Parameter::from(true);

        self::assertTrue($parameter->value);
        self::assertSame(PDO::PARAM_BOOL, $parameter->type);
    }

    public function testCreatesNullParameter(): void
    {
        $parameter = Parameter::from(null);

        self::assertNull($parameter->value);
        self::assertSame(PDO::PARAM_NULL, $parameter->type);
    }

    public function testCreatesFloatParameter(): void
    {
        $parameter = Parameter::from(19.95);

        self::assertSame('19.95', $parameter->value);
        self::assertSame(PDO::PARAM_STR, $parameter->type);
    }

    public function testCreatesBinaryParameter(): void
    {
        $parameter = Parameter::binary("A\x00\xFFB");

        self::assertSame("A\x00\xFFB", $parameter->value);
        self::assertSame(PDO::PARAM_LOB, $parameter->type);
    }

    public function testRejectsInfiniteFloat(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        Parameter::from(INF);
    }

    public function testRejectsNan(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        Parameter::from(NAN);
    }

    public function testRejectsUnsupportedParameterType(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Parameter('example', -1);
    }

    public function testRejectsMismatchedParameterType(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Parameter('42', PDO::PARAM_INT);
    }
}
