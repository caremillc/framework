<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Log\Level;
use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;

final class LevelTest extends TestCase
{
    public function testSupportsAllStandardLevels(): void
    {
        self::assertCount(8, Level::cases());

        foreach (Level::cases() as $level) {
            self::assertSame(
                $level,
                Level::fromPsr($level->value)
            );
        }
    }

    public function testOrdersSeverityLevels(): void
    {
        self::assertSame(
            [100, 200, 300, 400, 500, 600, 700, 800],
            array_map(
                static fn (Level $level): int =>
                    $level->priority(),
                Level::cases()
            )
        );
    }

    public function testAcceptsEqualSeverity(): void
    {
        self::assertTrue(
            Level::Warning->meets(Level::Warning)
        );
    }

    public function testAcceptsHigherSeverity(): void
    {
        self::assertTrue(
            Level::Error->meets(Level::Warning)
        );
    }

    public function testRejectsLowerSeverity(): void
    {
        self::assertFalse(
            Level::Info->meets(Level::Warning)
        );
    }

    public function testRejectsUnknownLevel(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        Level::fromPsr('verbose');
    }

    public function testRejectsNonStringLevel(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        Level::fromPsr(100);
    }
}
