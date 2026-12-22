<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Exception;

use Careminate\Config\Repository;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Exception\ExceptionHandler;
use Careminate\Http\Exception\HttpException;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Tests\Fixtures\Exception\RecordingExceptionReporter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Throwable;

final class ExceptionHandlerTest extends TestCase
{
    private Repository $config;

    private RecordingExceptionReporter $reporter;

    private ResponseFactory $responses;

    private ExceptionHandler $handler;

    protected function setUp(): void
    {
        $factory = new Psr17Factory();

        $this->config = new Repository();

        $this->reporter = new RecordingExceptionReporter();

        $this->responses = new ResponseFactory(
            $factory,
            $factory
        );

        $this->handler = new ExceptionHandler(
            $this->responses,
            $this->reporter,
            $this->config
        );
    }

    private function request(
        string $accept
    ): ServerRequestInterface {
        return new Psr17Factory()
            ->createServerRequest('GET', '/')
            ->withHeader('Accept', $accept);
    }

    public function testImplementsHandlerContract(): void
    {
        self::assertInstanceOf(
            ExceptionHandlerInterface::class,
            $this->handler
        );
    }

    public function testReportsUnexpectedException(): void
    {
        $exception = new RuntimeException(
            'Unexpected failure.'
        );

        $this->handler->report($exception);

        self::assertSame(
            [$exception],
            $this->reporter->exceptions()
        );
    }

    public function testDoesNotReportClientHttpException(): void
    {
        $this->handler->report(
            new HttpException(403)
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testReportsServerHttpException(): void
    {
        $exception = new HttpException(503);

        $this->handler->report($exception);

        self::assertSame(
            [$exception],
            $this->reporter->exceptions()
        );
    }

    public function testRenderDoesNotReportException(): void
    {
        $this->handler->render(
            new RuntimeException()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testHandleReportsAndRendersException(): void
    {
        $exception = new RuntimeException();

        $response = $this->handler->handle(
            $exception
        );

        self::assertSame(
            [$exception],
            $this->reporter->exceptions()
        );

        self::assertSame(
            500,
            $response->getStatusCode()
        );
    }

    public function testProductionResponseHidesExceptionDetails(): void
    {
        $response = $this->handler->render(
            new RuntimeException(
                'Sensitive internal failure.'
            )
        );

        self::assertSame(
            '500 Internal Server Error',
            (string) $response->getBody()
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );

        self::assertSame(
            'no-store',
            $response->getHeaderLine('Cache-Control')
        );
    }

    public function testDebugResponseIncludesExceptionDetails(): void
    {
        $this->config->set('app.debug', true);

        $response = $this->handler->render(
            new RuntimeException(
                'Development failure.'
            )
        );

        self::assertStringContainsString(
            'RuntimeException',
            (string) $response->getBody()
        );

        self::assertStringContainsString(
            'Development failure.',
            (string) $response->getBody()
        );
    }

    public function testDebugRequiresBooleanTrue(): void
    {
        $this->config->set('app.debug', 'true');

        $response = $this->handler->render(
            new RuntimeException('Private detail.')
        );

        self::assertSame(
            '500 Internal Server Error',
            (string) $response->getBody()
        );
    }

    public function testGenericExceptionCodeIsNotHttpStatus(): void
    {
        $response = $this->handler->render(
            new RuntimeException('Failure.', 404)
        );

        self::assertSame(
            500,
            $response->getStatusCode()
        );
    }

    public function testRendersNotFoundException(): void
    {
        $response = $this->handler->handle(
            new RouteNotFoundException('/missing')
        );

        self::assertSame(
            404,
            $response->getStatusCode()
        );

        self::assertSame(
            '404 Not Found',
            (string) $response->getBody()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testRendersMethodNotAllowedException(): void
    {
        $response = $this->handler->handle(
            new MethodNotAllowedException(
                ['GET', 'HEAD', 'POST']
            )
        );

        self::assertSame(
            405,
            $response->getStatusCode()
        );

        self::assertSame(
            'GET, HEAD, POST',
            $response->getHeaderLine('Allow')
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testRendersJsonErrorResponse(): void
    {
        $response = $this->handler->render(
            new HttpException(403, 'Private detail.'),
            $this->request('application/json')
        );

        self::assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );

        self::assertSame(
            '{"status":403,"message":"403 Forbidden"}',
            (string) $response->getBody()
        );
    }

    public function testNegotiatesUsingQualityValues(): void
    {
        $exception = new HttpException(403);

        $json = $this->handler->render(
            $exception,
            $this->request(
                'application/json;q=1, text/plain;q=0.5'
            )
        );

        $text = $this->handler->render(
            $exception,
            $this->request(
                'application/json;q=0.2, text/plain;q=1'
            )
        );

        self::assertSame(
            'application/json',
            $json->getHeaderLine('Content-Type')
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $text->getHeaderLine('Content-Type')
        );
    }

    public function testExplicitJsonExclusionOverridesWildcard(): void
    {
        $response = $this->handler->render(
            new HttpException(403),
            $this->request(
                'application/json;q=0, */*;q=1'
            )
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testNegotiatesApplicationWildcard(): void
    {
        $response = $this->handler->render(
            new HttpException(403),
            $this->request('application/*;q=0.8, text/plain;q=0.2')
        );

        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testMalformedQualityCannotSelectJson(): void
    {
        $response = $this->handler->render(
            new HttpException(403),
            $this->request('application/json;q=1x0, text/plain;q=0.5')
        );

        self::assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('Content-Type'));
    }

    public function testRendersDebugJsonResponse(): void
    {
        $this->config->set('app.debug', true);

        $response = $this->handler->render(
            new RuntimeException('Development failure.'),
            $this->request('application/json')
        );

        self::assertStringContainsString(
            '"exception":"RuntimeException"',
            (string) $response->getBody()
        );

        self::assertStringContainsString(
            '"detail":"Development failure."',
            (string) $response->getBody()
        );
    }

    public function testPreservesPermittedHttpHeaders(): void
    {
        $response = $this->handler->render(
            new HttpException(
                429,
                '',
                [
                    'Retry-After' => '60',
                    'Content-Length' => '9999',
                    'Content-Type' => 'text/html',
                ]
            )
        );

        self::assertSame(
            '60',
            $response->getHeaderLine('Retry-After')
        );

        self::assertFalse(
            $response->hasHeader('Content-Length')
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testReporterFailureDoesNotPreventRendering(): void
    {
        $reporter = new class () implements ExceptionReporterInterface {
            public function report(Throwable $exception): void
            {
                throw new RuntimeException(
                    'Reporter failure.'
                );
            }
        };

        $handler = new ExceptionHandler(
            $this->responses,
            $reporter,
            $this->config
        );

        $response = $handler->handle(
            new RuntimeException('Application failure.')
        );

        self::assertSame(
            500,
            $response->getStatusCode()
        );
    }
}
