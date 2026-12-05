<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Http\BinaryFileResponseFactory;
use Careminate\Http\ResponseEmitter;
use Careminate\Tests\Fixtures\Http\Output\RecordingHttpOutput;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class BinaryFileResponseFactoryTest extends TestCase
{
    private BinaryFileResponseFactory $files;

    private string $path;

    /**
     * @var list<StreamInterface>
     */
    private array $streams = [];

    protected function setUp(): void
    {
        $factory = new Psr17Factory();

        $this->files = new BinaryFileResponseFactory(
            $factory,
            $factory
        );

        $path = tempnam(
            sys_get_temp_dir(),
            'careminate-'
        );

        if ($path === false) {
            throw new RuntimeException(
                'Failed to create test fixture file.'
            );
        }

        $this->path = $path;

        if (
            file_put_contents(
                $this->path,
                "ABC\x00\xFFDEF"
            ) === false
        ) {
            throw new RuntimeException(
                'Failed to write test fixture file.'
            );
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->streams as $stream) {
            $stream->close();
        }

        if (
            isset($this->path)
            && is_file($this->path)
        ) {
            unlink($this->path);
        }
    }

    public function testCreatesBinaryDownload(): void
    {
        $response = $this->files->download(
            $this->path,
            'example.bin'
        );

        $this->streams[] = $response->getBody();

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            'application/octet-stream',
            $response->getHeaderLine(
                'Content-Type'
            )
        );

        self::assertStringStartsWith(
            'attachment;',
            $response->getHeaderLine(
                'Content-Disposition'
            )
        );

        self::assertSame(
            "ABC\x00\xFFDEF",
            (string) $response->getBody()
        );
    }

    public function testCreatesInlineResponse(): void
    {
        $response = $this->files->inline(
            $this->path,
            'application/octet-stream',
            'example.bin'
        );

        $this->streams[] = $response->getBody();

        self::assertStringStartsWith(
            'inline;',
            $response->getHeaderLine(
                'Content-Disposition'
            )
        );
    }

    public function testSetsContentLengthInBytes(): void
    {
        $response = $this->files->download(
            $this->path
        );

        $this->streams[] = $response->getBody();

        self::assertSame(
            '8',
            $response->getHeaderLine(
                'Content-Length'
            )
        );
    }

    public function testSetsSafeResponseHeaders(): void
    {
        $response = $this->files->download(
            $this->path
        );

        $this->streams[] = $response->getBody();

        self::assertSame(
            'nosniff',
            $response->getHeaderLine(
                'X-Content-Type-Options'
            )
        );

        self::assertSame(
            'private, no-store',
            $response->getHeaderLine(
                'Cache-Control'
            )
        );
    }

    public function testSupportsUnicodeFilename(): void
    {
        $response = $this->files->download(
            $this->path,
            'Résumé.pdf'
        );

        $this->streams[] = $response->getBody();

        self::assertStringContainsString(
            "filename*=UTF-8''R%C3%A9sum%C3%A9.pdf",
            $response->getHeaderLine(
                'Content-Disposition'
            )
        );
    }

    public function testRejectsMissingFile(): void
    {
        $this->expectException(
            RuntimeException::class
        );

        $this->files->download(
            $this->path . '.missing'
        );
    }

    public function testRejectsDirectory(): void
    {
        $this->expectException(
            RuntimeException::class
        );

        $this->files->download(
            dirname($this->path)
        );
    }

    public function testRejectsFilenameWithPathSeparator(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->files->download(
            $this->path,
            '../example.bin'
        );
    }

    public function testRejectsHeaderInjectionInFilename(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->files->download(
            $this->path,
            "example.bin\r\nX-Invalid: value"
        );
    }

    public function testRejectsInvalidContentType(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        $this->files->inline(
            $this->path,
            "text/plain\r\nX-Invalid: value"
        );
    }

    public function testEmitsBinaryBytesWithoutModification(): void
    {
        $response = $this->files->download(
            $this->path
        );

        $this->streams[] = $response->getBody();

        $output = new RecordingHttpOutput();

        $emitter = new ResponseEmitter(
            $output,
            3
        );

        $emitter->emit($response);

        self::assertSame(
            "ABC\x00\xFFDEF",
            $output->body()
        );

        self::assertSame(
            ['8'],
            $output->headerValues(
                'Content-Length'
            )
        );
    }

    public function testSuppressesBinaryBodyForHeadRequest(): void
    {
        $response = $this->files->download(
            $this->path
        );

        $this->streams[] = $response->getBody();

        $output = new RecordingHttpOutput();

        $emitter = new ResponseEmitter(
            $output
        );

        $emitter->emit(
            $response,
            true
        );

        self::assertSame(
            '',
            $output->body()
        );

        self::assertSame(
            ['8'],
            $output->headerValues(
                'Content-Length'
            )
        );
    }
}
