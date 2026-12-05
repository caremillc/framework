<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Routing;

use Careminate\Foundation\Application;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Contract\UrlGeneratorInterface;
use Careminate\Routing\Exception\UrlGenerationException;
use Careminate\Routing\RouteCollection;
use Careminate\Routing\Router;
use Careminate\Routing\RoutingServiceProvider;
use Careminate\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;

final class UrlGeneratorTest extends TestCase
{
    private Router $router;

    private UrlGenerator $generator;

    protected function setUp(): void
    {
        $this->router = new Router(
            new RouteCollection()
        );

        $this->generator = new UrlGenerator(
            $this->router
        );

        $this->router->get(
            '/',
            static fn (): string => 'Home',
            'home'
        );

        $this->router->get(
            '/users/{id}',
            static fn (): string => 'User',
            'users.show',
            ['id' => '[0-9]+']
        );

        $this->router->get(
            '/hello/{name}',
            static fn (): string => 'Hello',
            'hello'
        );
    }

    public function testImplementsUrlGeneratorContract(): void
    {
        self::assertInstanceOf(
            UrlGeneratorInterface::class,
            $this->generator
        );
    }

    public function testGeneratesStaticRoute(): void
    {
        self::assertSame(
            '/',
            $this->generator->route('home')
        );
    }

    public function testGeneratesDynamicRoute(): void
    {
        self::assertSame(
            '/users/42',
            $this->generator->route(
                'users.show',
                ['id' => 42]
            )
        );
    }

    public function testEncodesRouteParameter(): void
    {
        self::assertSame(
            '/hello/John%20Doe',
            $this->generator->route(
                'hello',
                ['name' => 'John Doe']
            )
        );
    }

    public function testEncodesUnicodeParameter(): void
    {
        self::assertSame(
            '/hello/R%C3%A9sum%C3%A9',
            $this->generator->route(
                'hello',
                ['name' => 'Résumé']
            )
        );
    }

    public function testGeneratesQueryString(): void
    {
        self::assertSame(
            '/users/42?include=profile&search=John%20Doe',
            $this->generator->route(
                'users.show',
                ['id' => 42],
                [
                    'include' => 'profile',
                    'search' => 'John Doe',
                ]
            )
        );
    }

    public function testRejectsUnknownRoute(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route('missing');
    }

    public function testRejectsMissingParameter(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route(
            'users.show'
        );
    }

    public function testRejectsUnexpectedParameter(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route(
            'users.show',
            [
                'id' => 42,
                'extra' => 'invalid',
            ]
        );
    }

    public function testRejectsInvalidConstraint(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route(
            'users.show',
            ['id' => 'invalid']
        );
    }

    public function testRejectsSlashInParameter(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route(
            'hello',
            ['name' => 'one/two']
        );
    }

    public function testRejectsDotSegmentParameter(): void
    {
        $this->expectException(
            UrlGenerationException::class
        );

        $this->generator->route(
            'hello',
            ['name' => '..']
        );
    }

    public function testGeneratesNestedGroupRoute(): void
    {
        $this->router->group(
            [
                'prefix' => '/api/v1',
                'name' => 'api.',
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->get(
                    '/reports/{id}',
                    static fn (): string => 'Report',
                    'reports.show'
                );
            }
        );

        self::assertSame(
            '/api/v1/reports/42',
            $this->generator->route(
                'api.reports.show',
                ['id' => 42]
            )
        );
    }

    public function testResolvesUrlGeneratorThroughContainer(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            RoutingServiceProvider::class
        );

        $container = $application->container();

        $router = $container->make(
            RouterInterface::class
        );

        $router->get(
            '/reports',
            static fn (): string => 'Reports',
            'reports.index'
        );

        $generator = $container->make(
            UrlGeneratorInterface::class
        );

        self::assertSame(
            '/reports',
            $generator->route('reports.index')
        );

        self::assertSame(
            $generator,
            $container->get(UrlGenerator::class)
        );

        self::assertSame(
            $generator,
            $container->get('url')
        );
    }
}
