<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Foundation\Application;
use Careminate\Http\BinaryFileResponseFactory;
use Careminate\Http\Contract\HttpOutputInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\Output\NativeHttpOutput;
use Careminate\Http\ResponseEmitter;
use PHPUnit\Framework\TestCase;

final class OutputServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            HttpServiceProvider::class
        );

        return $application;
    }

    public function testRegistersNativeHttpOutput(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            NativeHttpOutput::class,
            $container->get(
                HttpOutputInterface::class
            )
        );
    }

    public function testOutputAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(
                NativeHttpOutput::class
            ),
            $container->get(
                HttpOutputInterface::class
            )
        );
    }

    public function testRegistersResponseEmitter(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ResponseEmitter::class,
            $container->get(
                ResponseEmitterInterface::class
            )
        );
    }

    public function testEmitterAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(
                ResponseEmitter::class
            ),
            $container->get(
                ResponseEmitterInterface::class
            )
        );
    }

    public function testRegistersBinaryFileResponseFactory(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertTrue(
            $container->has(
                BinaryFileResponseFactory::class
            )
        );

        self::assertInstanceOf(
            BinaryFileResponseFactory::class,
            $container->get(
                BinaryFileResponseFactory::class
            )
        );
    }

    public function testBinaryFactoryIsSingleton(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(
                BinaryFileResponseFactory::class
            ),
            $container->get(
                BinaryFileResponseFactory::class
            )
        );
    }

    public function testOutputServicesAreApplicationScoped(): void
    {
        $first = $this->createApplication()
            ->container()
            ->make(HttpOutputInterface::class);

        $second = $this->createApplication()
            ->container()
            ->make(HttpOutputInterface::class);

        self::assertNotSame(
            $first,
            $second
        );
    }
}
