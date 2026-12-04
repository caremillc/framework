<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\ResponseFactory;
use InvalidArgumentException;
use JsonException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ResponseFactoryTest extends TestCase
{
    private function createFactory(): ResponseFactory
    {
        $factory = new Psr17Factory();

        return new ResponseFactory(
            $factory,
            $factory
        );
    }

    public function testCreatesPsrResponse(): void
    {
        self::assertInstanceOf(
            ResponseInterface::class,
            $this->createFactory()->create()
        );
    }

    public function testDefaultResponseStatus(): void
    {
        self::assertSame(
            200,
            $this->createFactory()
                ->create()
                ->getStatusCode()
        );
    }

    public function testCustomResponseStatus(): void
    {
        self::assertSame(
            201,
            $this->createFactory()
                ->create(201)
                ->getStatusCode()
        );
    }

    public function testCreatesTextResponse(): void
    {
        $response = $this->createFactory()->text(
            'Careminate'
        );

        self::assertSame(
            'Careminate',
            (string) $response->getBody()
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testCreatesHtmlResponse(): void
    {
        $response = $this->createFactory()->html(
            '<h1>Careminate</h1>'
        );

        self::assertSame(
            '<h1>Careminate</h1>',
            (string) $response->getBody()
        );

        self::assertSame(
            'text/html; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testCreatesJsonResponse(): void
    {
        $response = $this->createFactory()->json([
            'success' => true,
        ]);

        self::assertSame(
            '{"success":true}',
            (string) $response->getBody()
        );

        self::assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testCreatesJsonResponseWithCustomStatus(): void
    {
        $response = $this->createFactory()->json(
            ['created' => true],
            201
        );

        self::assertSame(
            201,
            $response->getStatusCode()
        );
    }

    public function testJsonPreservesUnicode(): void
    {
        $response = $this->createFactory()->json([
            'message' => 'مرحبا',
        ]);

        self::assertSame(
            '{"message":"مرحبا"}',
            (string) $response->getBody()
        );
    }

    public function testJsonEncodingFailureThrowsException(): void
    {
        $this->expectException(JsonException::class);

        $this->createFactory()->json(
            "\xB1\x31"
        );
    }

    public function testCreatesRedirectResponse(): void
    {
        $response = $this->createFactory()->redirect(
            '/dashboard'
        );

        self::assertSame(
            302,
            $response->getStatusCode()
        );

        self::assertSame(
            '/dashboard',
            $response->getHeaderLine('Location')
        );
    }

    public function testCreatesPermanentRedirect(): void
    {
        $response = $this->createFactory()->redirect(
            '/new-location',
            301
        );

        self::assertSame(
            301,
            $response->getStatusCode()
        );
    }

    public function testRejectsInvalidRedirectStatus(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->createFactory()->redirect(
            '/dashboard',
            200
        );
    }

    public function testRejectsEmptyRedirectLocation(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->createFactory()->redirect('');
    }

    public function testCreatesNoContentResponse(): void
    {
        $response = $this->createFactory()->noContent();

        self::assertSame(
            204,
            $response->getStatusCode()
        );

        self::assertSame(
            '',
            (string) $response->getBody()
        );
    }

    public function testSupportsCaseInsensitiveHeaders(): void
    {
        $response = $this->createFactory()->json([]);

        self::assertSame(
            'application/json',
            $response->getHeaderLine('content-type')
        );
    }

    public function testSupportsMultipleHeaderValues(): void
    {
        $response = $this->createFactory()
            ->create()
            ->withHeader('X-Example', 'first')
            ->withAddedHeader('X-Example', 'second');

        self::assertSame(
            ['first', 'second'],
            $response->getHeader('X-Example')
        );
    }

    public function testResponseMessagesAreImmutable(): void
    {
        $original = $this->createFactory()->create();

        $modified = $original->withStatus(201);

        self::assertSame(
            200,
            $original->getStatusCode()
        );

        self::assertSame(
            201,
            $modified->getStatusCode()
        );

        self::assertNotSame(
            $original,
            $modified
        );
    }

    public function testCreatesIndependentResponses(): void
    {
        $factory = $this->createFactory();

        self::assertNotSame(
            $factory->create(),
            $factory->create()
        );
    }
}
