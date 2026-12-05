<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Controller;

use Careminate\Container\Container;
use Careminate\Controller\ArgumentResolver;
use Careminate\Controller\Exception\ArgumentResolutionException;
use Careminate\Http\Exception\HttpException;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Route;
use Careminate\Routing\RouteMatch;
use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionFunction;

final class ArgumentResolverTest extends TestCase
{
    private Container $container;

    private ArgumentResolver $resolver;

    private ServerRequestInterface $request;

    protected function setUp(): void
    {
        $this->container = new Container();

        $this->resolver = new ArgumentResolver(
            $this->container
        );

        $this->request = new Psr17Factory()
            ->createServerRequest('GET', '/');
    }

    /**
     * @param array<string, string> $parameters
     * @return list<mixed>
     */
    private function resolve(
        Closure $action,
        array $parameters = []
    ): array {
        $match = new RouteMatch(
            new Route(['GET'], '/', $action),
            $parameters
        );

        return $this->resolver->resolve(
            new ReflectionFunction($action),
            $this->request,
            $match
        );
    }

    public function testResolvesEmptyArguments(): void
    {
        self::assertSame(
            [],
            $this->resolve(
                static fn (): string => 'Home'
            )
        );
    }

    public function testInjectsRequest(): void
    {
        $arguments = $this->resolve(
            static fn (
                ServerRequestInterface $request
            ): string => $request->getMethod()
        );

        self::assertSame(
            [$this->request],
            $arguments
        );
    }

    public function testInjectsRouteMatch(): void
    {
        $action = static fn (
            RouteMatch $match
        ): ?string => $match->parameter('id');

        $match = new RouteMatch(
            new Route(['GET'], '/', $action),
            ['id' => '42']
        );

        self::assertSame(
            [$match],
            $this->resolver->resolve(
                new ReflectionFunction($action),
                $this->request,
                $match
            )
        );
    }


    public function testInjectsLegacyParameterArray(): void
    {
        $action =
            /**
             * @param array<string, string> $parameters
             */
            static function (
                ServerRequestInterface $request,
                array $parameters
            ): string {
                return $request->getMethod();
            };

        self::assertSame(
            [
                $this->request,
                ['id' => '42'],
            ],
            $this->resolve(
                $action,
                ['id' => '42']
            )
        );
    }

    public function testResolvesStringParameter(): void
    {
        self::assertSame(
            ['Careminate'],
            $this->resolve(
                static fn (string $name): string => $name,
                ['name' => 'Careminate']
            )
        );
    }

    public function testResolvesIntegerParameter(): void
    {
        self::assertSame(
            [42],
            $this->resolve(
                static fn (int $id): int => $id,
                ['id' => '42']
            )
        );
    }

    public function testResolvesFloatParameter(): void
    {
        self::assertSame(
            [19.95],
            $this->resolve(
                static fn (float $price): float => $price,
                ['price' => '19.95']
            )
        );
    }

    public function testResolvesBooleanParameter(): void
    {
        $action = static fn (
            bool $active
        ): bool => $active;

        self::assertSame(
            [true],
            $this->resolve(
                $action,
                ['active' => 'true']
            )
        );

        self::assertSame(
            [false],
            $this->resolve(
                $action,
                ['active' => 'false']
            )
        );

        self::assertSame(
            [false],
            $this->resolve(
                $action,
                ['active' => '0']
            )
        );
    }

    public function testResolvesDefaultValue(): void
    {
        self::assertSame(
            [10],
            $this->resolve(
                static fn (int $limit = 10): int => $limit
            )
        );
    }

    public function testResolvesNullableParameter(): void
    {
        self::assertSame(
            [null],
            $this->resolve(
                static fn (?string $name): ?string => $name
            )
        );
    }

    public function testResolvesContainerDependency(): void
    {
        $factory = new Psr17Factory();

        $responses = new ResponseFactory(
            $factory,
            $factory
        );

        $this->container->instance(
            ResponseFactory::class,
            $responses
        );

        self::assertSame(
            [$responses],
            $this->resolve(
                static fn (
                    ResponseFactory $responses
                ): ResponseFactory => $responses
            )
        );
    }

    public function testRejectsInvalidInteger(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(400);

        $this->resolve(
            static fn (int $id): int => $id,
            ['id' => 'invalid']
        );
    }

    public function testRejectsIntegerOverflow(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(400);

        $this->resolve(
            static fn (int $id): int => $id,
            ['id' => (string) PHP_INT_MAX . '0']
        );
    }

    public function testRejectsInvalidBoolean(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(400);

        $this->resolve(
            static fn (bool $active): bool => $active,
            ['active' => 'maybe']
        );
    }

    public function testRejectsMissingRequiredArgument(): void
    {
        $this->expectException(
            ArgumentResolutionException::class
        );

        $this->resolve(
            static fn (string $name): string => $name
        );
    }

    public function testRejectsUnionType(): void
    {
        $this->expectException(
            ArgumentResolutionException::class
        );

        $this->resolve(
            static fn (
                int|string $id
            ): int|string => $id,
            ['id' => '42']
        );
    }

    public function testRejectsReferenceParameter(): void
    {
        $this->expectException(
            ArgumentResolutionException::class
        );

        $this->resolve(
            static function (string &$value): void {
                $value = 'Modified';
            },
            ['value' => 'Original']
        );
    }

    public function testRejectsVariadicParameter(): void
    {
        $this->expectException(
            ArgumentResolutionException::class
        );

        $this->resolve(
            static function (string ...$values): void {
            }
        );
    }
}
