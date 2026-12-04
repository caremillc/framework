<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Environment;

use Careminate\Environment\Loader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LoaderTest extends TestCase
{
    private function fixturePath(): string
    {
        return dirname(__DIR__, 2)
            . '/Fixtures/Environment';
    }

    public function testLoadsEnvironmentFile(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [],
            'environment.env'
        );

        self::assertSame(
            'Careminate Test',
            $repository->get('APP_NAME')
        );

        self::assertSame(
            'testing',
            $repository->get('APP_ENV')
        );
    }

    public function testLoadsQuotedValues(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [],
            'environment.env'
        );

        self::assertSame(
            'Careminate Test',
            $repository->get('APP_NAME')
        );
    }

    public function testResolvesFileInterpolation(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [],
            'environment.env'
        );

        self::assertSame(
            'Careminate Framework',
            $repository->get('FULL_NAME')
        );
    }

    public function testSystemVariablesTakePrecedence(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [
                'APP_ENV' => 'production',
            ],
            'environment.env'
        );

        self::assertSame(
            'production',
            $repository->get('APP_ENV')
        );
    }

    public function testRetainsNonConflictingFileValues(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [
                'APP_ENV' => 'production',
            ],
            'environment.env'
        );

        self::assertSame(
            'Careminate Test',
            $repository->get('APP_NAME')
        );
    }

    public function testRetainsSystemOnlyVariables(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [
                'SYSTEM_ONLY' => 'system-value',
            ],
            'environment.env'
        );

        self::assertSame(
            'system-value',
            $repository->get('SYSTEM_ONLY')
        );
    }

    public function testMissingEnvironmentFileIsAllowed(): void
    {
        $repository = new Loader()->load(
            $this->fixturePath(),
            [
                'APP_NAME' => 'Careminate',
            ],
            'nonexistent.env'
        );

        self::assertSame(
            'Careminate',
            $repository->get('APP_NAME')
        );
    }

    public function testRejectsMissingDirectory(): void
    {
        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'careminate-'
            . bin2hex(random_bytes(16));

        $this->expectException(
            InvalidArgumentException::class
        );

        new Loader()->load($path, []);
    }

    public function testLoaderDoesNotModifyGlobalEnvironment(): void
    {
        $environment = $_ENV;
        $server = $_SERVER;
        $process = getenv();

        new Loader()->load(
            $this->fixturePath(),
            [],
            'environment.env'
        );

        self::assertSame($environment, $_ENV);
        self::assertSame($server, $_SERVER);
        self::assertSame($process, getenv());
    }

    public function testSeparateLoadsAreIsolated(): void
    {
        $loader = new Loader();

        $first = $loader->load(
            $this->fixturePath(),
            [
                'APP_NAME' => 'First',
            ],
            'environment.env'
        );

        $second = $loader->load(
            $this->fixturePath(),
            [
                'APP_NAME' => 'Second',
            ],
            'environment.env'
        );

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
