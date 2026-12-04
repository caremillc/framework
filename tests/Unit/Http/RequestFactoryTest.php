<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\RequestFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class RequestFactoryTest extends TestCase
{
    private function createFactory(): RequestFactory
    {
        $factory = new Psr17Factory();

        return new RequestFactory(
            $factory,
            new ServerRequestCreator(
                $factory,
                $factory,
                $factory,
                $factory
            )
        );
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(
            RequestFactoryInterface::class,
            $this->createFactory()
        );
    }

    public function testCreatesServerRequest(): void
    {
        $request = $this->createFactory()->create(
            'GET',
            'https://example.com/'
        );

        self::assertInstanceOf(
            ServerRequestInterface::class,
            $request
        );
    }

    public function testPreservesHttpMethod(): void
    {
        $request = $this->createFactory()->create(
            'POST',
            '/users'
        );

        self::assertSame(
            'POST',
            $request->getMethod()
        );
    }

    public function testPreservesRequestPath(): void
    {
        $request = $this->createFactory()->create(
            'GET',
            'https://example.com/users'
        );

        self::assertSame(
            '/users',
            $request->getUri()->getPath()
        );
    }

    public function testPreservesUriComponents(): void
    {
        $request = $this->createFactory()->create(
            'GET',
            'https://example.com:8443/users?page=2'
        );

        self::assertSame(
            'https',
            $request->getUri()->getScheme()
        );

        self::assertSame(
            'example.com',
            $request->getUri()->getHost()
        );

        self::assertSame(
            8443,
            $request->getUri()->getPort()
        );

        self::assertSame(
            'page=2',
            $request->getUri()->getQuery()
        );
    }

    public function testPreservesServerParameters(): void
    {
        $parameters = [
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $request = $this->createFactory()->create(
            'GET',
            '/',
            $parameters
        );

        self::assertSame(
            $parameters,
            $request->getServerParams()
        );
    }

    public function testSupportsCaseInsensitiveHeaders(): void
    {
        $request = $this->createFactory()
            ->create('GET', '/')
            ->withHeader(
                'Content-Type',
                'application/json'
            );

        self::assertSame(
            'application/json',
            $request->getHeaderLine('content-type')
        );
    }

    public function testSupportsQueryParameters(): void
    {
        $request = $this->createFactory()
            ->create('GET', '/users')
            ->withQueryParams([
                'page' => '2',
            ]);

        self::assertSame(
            ['page' => '2'],
            $request->getQueryParams()
        );
    }

    public function testSupportsCookies(): void
    {
        $request = $this->createFactory()
            ->create('GET', '/')
            ->withCookieParams([
                'locale' => 'en',
            ]);

        self::assertSame(
            ['locale' => 'en'],
            $request->getCookieParams()
        );
    }

    public function testSupportsParsedBody(): void
    {
        $data = [
            'name' => 'Careminate',
        ];

        $request = $this->createFactory()
            ->create('POST', '/')
            ->withParsedBody($data);

        self::assertSame(
            $data,
            $request->getParsedBody()
        );
    }

    public function testSupportsRequestAttributes(): void
    {
        $request = $this->createFactory()
            ->create('GET', '/users/10')
            ->withAttribute('id', 10);

        self::assertSame(
            10,
            $request->getAttribute('id')
        );
    }

    public function testRequestMessagesAreImmutable(): void
    {
        $original = $this->createFactory()->create(
            'GET',
            '/'
        );

        $modified = $original->withMethod('POST');

        self::assertSame(
            'GET',
            $original->getMethod()
        );

        self::assertSame(
            'POST',
            $modified->getMethod()
        );

        self::assertNotSame(
            $original,
            $modified
        );
    }

    public function testCreatesIndependentRequests(): void
    {
        $factory = $this->createFactory();

        self::assertNotSame(
            $factory->create('GET', '/'),
            $factory->create('GET', '/')
        );
    }

    public function testSupportsRawRequestBody(): void
    {
        $streamFactory = new Psr17Factory();

        $request = $this->createFactory()
            ->create('POST', '/')
            ->withBody(
                $streamFactory->createStream(
                    '{"name":"Careminate"}'
                )
            );

        self::assertSame(
            '{"name":"Careminate"}',
            (string) $request->getBody()
        );
    }
}
