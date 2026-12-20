<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security;

use Careminate\Http\ResponseFactory;
use Careminate\Security\Http\UnhandledExceptionMiddleware;
use Careminate\Security\Logging\SecurityEvent;
use Careminate\Security\Logging\SecurityEventLogger;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

final class SensitiveDataHardeningTest extends TestCase
{
    public function testLoggerDiscardsSecretsAndArbitraryContext(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('log')->with(
            LogLevel::ERROR,
            'Unhandled application exception.',
            ['status_code' => 500],
        );

        new SecurityEventLogger($logger)->record(SecurityEvent::UnhandledException, [
            'status_code' => 500,
            'password' => 'example-secret',
            'exception' => new \RuntimeException('private database details'),
            'request' => ['Authorization' => 'private token'],
            'api_key' => 'example-key',
        ]);
    }

    public function testLoggerRejectsStringAndOutOfRangeStatus(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(2))->method('log')->with(
            LogLevel::WARNING,
            'Invalid encrypted cookie.',
            [],
        );
        $events = new SecurityEventLogger($logger);
        $events->record(SecurityEvent::InvalidCookie, ['status_code' => 'secret']);
        $events->record(SecurityEvent::InvalidCookie, ['status_code' => 800]);
    }

    public function testUnhandledExceptionDoesNotExposeSecret(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('log')->with(
            LogLevel::ERROR,
            'Unhandled application exception.',
            ['status_code' => 500],
        );
        $factory = new Psr17Factory();
        $middleware = new UnhandledExceptionMiddleware(new ResponseFactory($factory, $factory), new SecurityEventLogger($logger));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new \RuntimeException('secret database connection'));

        $response = $middleware->process($factory->createServerRequest('GET', 'https://example.test/'), $handler);
        self::assertSame(500, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('Internal server error.', (string) $response->getBody());
        self::assertStringNotContainsString('secret database connection', (string) $response->getBody());
    }

    public function testLoggingFailureStillProducesGenericError(): void
    {
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('log')->willThrowException(new \RuntimeException('private logger failure'));
        $factory = new Psr17Factory();
        $middleware = new UnhandledExceptionMiddleware(new ResponseFactory($factory, $factory), new SecurityEventLogger($logger));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new \RuntimeException('private exception'));
        $response = $middleware->process($factory->createServerRequest('GET', 'https://example.test/'), $handler);
        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('private', (string) $response->getBody());
    }
}
