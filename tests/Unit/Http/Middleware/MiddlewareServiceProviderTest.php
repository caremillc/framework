<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Middleware;

use Careminate\Foundation\Application;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\MiddlewarePipeline;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Tests\Fixtures\Http\Middleware\ExampleMiddleware;
use PHPUnit\Framework\TestCase;

final class MiddlewareServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 4)
        );

        $application->register(
            MiddlewareServiceProvider::class
        );

        return $application;
    }

    public function testRegistersServiceProvider(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->hasProvider(
                MiddlewareServiceProvider::class
            )
        );
    }

    public function testRegistersConcretePipeline(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            MiddlewarePipeline::class,
            $container->get(
                MiddlewarePipeline::class
            )
        );
    }

    public function testRegistersPipelineContract(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            PipelineInterface::class,
            $container->get(
                PipelineInterface::class
            )
        );
    }

    public function testAliasesResolveSamePipeline(): void
    {
        $container = $this->createApplication()
            ->container();

        $pipeline = $container->get(
            MiddlewarePipeline::class
        );

        self::assertSame(
            $pipeline,
            $container->get(
                PipelineInterface::class
            )
        );

        self::assertSame(
            $pipeline,
            $container->get('middleware')
        );
    }

    public function testPipelineIsSingleton(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(
                MiddlewarePipeline::class
            ),
            $container->get(
                MiddlewarePipeline::class
            )
        );
    }

    public function testApplicationsHaveIndependentPipelines(): void
    {
        $first = $this->createApplication()
            ->container()
            ->make(PipelineInterface::class);

        $second = $this->createApplication()
            ->container()
            ->make(PipelineInterface::class);

        $first->pipe(
            ExampleMiddleware::class
        );

        self::assertNotSame($first, $second);

        self::assertCount(
            1,
            $first->middleware()
        );

        self::assertSame(
            [],
            $second->middleware()
        );
    }

    public function testApplicationBootsWithMiddlewareProvider(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertInstanceOf(
            PipelineInterface::class,
            $application->container()->get(
                PipelineInterface::class
            )
        );
    }
}
