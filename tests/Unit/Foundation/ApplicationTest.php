<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Foundation\Application;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    public function testApplicationStoresBasePath(): void
    {
        $path = dirname(__DIR__, 3);

        $application = new Application($path);

        self::assertSame(
            realpath($path),
            $application->basePath()
        );
    }

    public function testApplicationNormalizesBasePath(): void
    {
        $path = dirname(__DIR__, 3);

        $application = new Application(
            $path . DIRECTORY_SEPARATOR . '.'
        );

        self::assertSame(
            realpath($path),
            $application->basePath()
        );
    }

    public function testApplicationRejectsNonexistentPath(): void
    {
        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'careminate-'
            . bin2hex(random_bytes(16));

        $this->expectException(
            InvalidArgumentException::class
        );

        new Application($path);
    }

    public function testApplicationRejectsFileAsBasePath(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Application(__FILE__);
    }
}
