<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\Exception\ResponseEmissionException;
use Careminate\Http\ResponseEmitter;
use Careminate\Tests\Fixtures\Http\Output\RecordingHttpOutput;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class AdvancedResponseEmitterTest extends TestCase
{
    private Psr17Factory $factory;

    private RecordingHttpOutput $output;

    private ResponseEmitter $emitter;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();

        $this->output = new RecordingHttpOutput();

        $this->emitter = new ResponseEmitter(
            $this->output,
            4
        );
    }

    private function response(
        string $body = 'Hello',
        int $status = 200
    ): ResponseInterface {
        return $this->factory
            ->createResponse($status)
            ->withBody(
                $this->factory->createStream($body)
            );
    }

    public function testEmitsStatusAndBody(): void
    {
        $this->emitter->emit(
            $this->response('Created', 201)
        );

        self::assertSame(
            [201, 201],
            $this->output->statuses
        );

        self::assertSame(
            'Created',
            $this->output->body()
        );
    }

    public function testEmitsBodyInConfiguredChunks(): void
    {
        $this->emitter->emit(
            $this->response('ABCDEFGHIJ')
        );

        self::assertSame(
            ['ABCD', 'EFGH', 'IJ'],
            $this->output->chunks
        );
    }

    public function testPreservesRepeatedHeaders(): void
    {
        $response = $this->response()
            ->withHeader(
                'X-Example',
                ['first', 'second']
            );

        $this->emitter->emit($response);

        self::assertSame(
            [
                [
                    'name' => 'X-Example',
                    'value' => 'first',
                    'replace' => true,
                ],
                [
                    'name' => 'X-Example',
                    'value' => 'second',
                    'replace' => false,
                ],
            ],
            $this->output->headers
        );
    }

    public function testPreservesMultipleCookies(): void
    {
        $response = $this->response()
            ->withHeader(
                'Set-Cookie',
                [
                    'theme=dark; Path=/',
                    'language=en; Path=/',
                ]
            );

        $this->emitter->emit($response);

        self::assertSame(
            [
                'theme=dark; Path=/',
                'language=en; Path=/',
            ],
            $this->output->headerValues(
                'Set-Cookie'
            )
        );

        self::assertSame(
            [false, false],
            array_column(
                $this->output->headers,
                'replace'
            )
        );
    }

    public function testRejectsPreviouslySentHeaders(): void
    {
        $this->output->sent = true;

        $this->expectException(
            ResponseEmissionException::class
        );

        $this->emitter->emit(
            $this->response()
        );
    }

    public function testSuppressesHeadResponseBody(): void
    {
        $response = $this->response()
            ->withHeader(
                'Content-Length',
                '5'
            );

        $this->emitter->emit(
            $response,
            true
        );

        self::assertSame(
            '',
            $this->output->body()
        );

        self::assertSame(
            ['5'],
            $this->output->headerValues(
                'Content-Length'
            )
        );
    }

    public function testSuppressesInformationalBody(): void
    {
        $response = $this->response(
            'Unexpected body',
            103
        )->withHeader(
            'Content-Length',
            '15'
        );

        $this->emitter->emit($response);

        self::assertSame(
            [],
            $this->output->chunks
        );

        self::assertSame(
            [],
            $this->output->headerValues(
                'Content-Length'
            )
        );
    }

    public function testRemovesContentLengthFrom204Response(): void
    {
        $response = $this->response(
            'Hello',
            204
        )->withHeader(
            'Content-Length',
            '5'
        );

        $this->emitter->emit($response);

        self::assertSame(
            [],
            $this->output->chunks
        );

        self::assertSame(
            [],
            $this->output->headerValues(
                'Content-Length'
            )
        );

        self::assertContains(
            'Content-Length',
            $this->output->removedHeaders
        );
    }

    public function testNormalizes205Response(): void
    {
        $response = $this->response(
            'Hello',
            205
        )->withHeader(
            'Content-Length',
            '5'
        );

        $this->emitter->emit($response);

        self::assertSame(
            [],
            $this->output->chunks
        );

        self::assertSame(
            ['0'],
            $this->output->headerValues(
                'Content-Length'
            )
        );
    }

    public function testPreserves304RepresentationLength(): void
    {
        $response = $this->response(
            '',
            304
        )->withHeader(
            'Content-Length',
            '500'
        );

        $this->emitter->emit($response);

        self::assertSame(
            [],
            $this->output->chunks
        );

        self::assertSame(
            ['500'],
            $this->output->headerValues(
                'Content-Length'
            )
        );
    }

    public function testPreservesValidContentLength(): void
    {
        $response = $this->response('Hello')
            ->withHeader(
                'Content-Length',
                '5'
            );

        $this->emitter->emit($response);

        self::assertSame(
            ['5'],
            $this->output->headerValues(
                'Content-Length'
            )
        );

        self::assertSame(
            'Hello',
            $this->output->body()
        );
    }

    public function testRejectsIncorrectContentLength(): void
    {
        $response = $this->response('Hello')
            ->withHeader(
                'Content-Length',
                '100'
            );

        try {
            $this->emitter->emit($response);

            self::fail(
                'Incorrect Content-Length was accepted.'
            );
        } catch (ResponseEmissionException) {
            self::assertSame(
                [],
                $this->output->statuses
            );

            self::assertSame(
                [],
                $this->output->chunks
            );
        }
    }

    public function testRemovesUnsupportedTransferFraming(): void
    {
        $response = $this->response()
            ->withHeader(
                'Transfer-Encoding',
                'chunked'
            )
            ->withHeader(
                'Content-Length',
                '5'
            )
            ->withHeader(
                'Trailer',
                'X-Checksum'
            );

        $this->emitter->emit($response);

        self::assertSame(
            [],
            $this->output->headerValues(
                'Transfer-Encoding'
            )
        );

        self::assertSame(
            [],
            $this->output->headerValues(
                'Content-Length'
            )
        );

        self::assertSame(
            [],
            $this->output->headerValues(
                'Trailer'
            )
        );

        self::assertSame(
            'Hello',
            $this->output->body()
        );
    }

    public function testRewindsSeekableStream(): void
    {
        $response = $this->response(
            'ABCDEFGH'
        );

        $response->getBody()->read(3);

        $this->emitter->emit($response);

        self::assertSame(
            'ABCDEFGH',
            $this->output->body()
        );
    }

    public function testSupportsNonSeekableStream(): void
    {
        $body = $this->createMock(
            StreamInterface::class
        );

        $body->method('isReadable')
            ->willReturn(true);

        $body->method('isSeekable')
            ->willReturn(false);

        $body->expects(self::never())
            ->method('rewind');

        $body->expects(self::exactly(3))
            ->method('read')
            ->with(4)
            ->willReturnOnConsecutiveCalls(
                'ABCD',
                'EF',
                ''
            );

        $body->method('eof')
            ->willReturn(true);

        $response = $this->factory
            ->createResponse()
            ->withBody($body);

        $this->emitter->emit($response);

        self::assertSame(
            'ABCDEF',
            $this->output->body()
        );
    }

    public function testRejectsStalledStream(): void
    {
        $body = $this->createStub(
            StreamInterface::class
        );

        $body->method('isReadable')
            ->willReturn(true);

        $body->method('isSeekable')
            ->willReturn(false);

        $body->method('read')
            ->willReturn('');

        $body->method('eof')
            ->willReturn(false);

        $this->expectException(
            ResponseEmissionException::class
        );

        $this->expectExceptionMessage(
            'Response body stream stalled before reaching EOF.'
        );

        $this->emitter->emit(
            $this->factory
                ->createResponse()
                ->withBody($body)
        );
    }

    public function testStopsAfterClientDisconnection(): void
    {
        $this->output->disconnectAfterWrites = 1;

        $this->emitter->emit(
            $this->response('ABCDEFGHIJ')
        );

        self::assertSame(
            ['ABCD'],
            $this->output->chunks
        );
    }

    public function testSkipsAlreadyDisconnectedClient(): void
    {
        $this->output->disconnected = true;

        $this->emitter->emit(
            $this->response()
        );

        self::assertSame(
            [],
            $this->output->statuses
        );

        self::assertSame(
            [],
            $this->output->headers
        );

        self::assertSame(
            [],
            $this->output->chunks
        );
    }

    public function testWrapsStreamReadFailure(): void
    {
        $failure = new RuntimeException(
            'Stream read failure.'
        );

        $body = $this->createStub(
            StreamInterface::class
        );

        $body->method('isReadable')
            ->willReturn(true);

        $body->method('isSeekable')
            ->willReturn(false);

        $body->method('read')
            ->willThrowException($failure);

        try {
            $this->emitter->emit(
                $this->factory
                    ->createResponse()
                    ->withBody($body)
            );

            self::fail(
                'Stream failure was not propagated.'
            );
        } catch (ResponseEmissionException $exception) {
            self::assertSame(
                $failure,
                $exception->getPrevious()
            );
        }
    }

    public function testRejectsInvalidChunkSize(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new ResponseEmitter(
            $this->output,
            0
        );
    }
}
