<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem\Upload;

use Careminate\Authentication\Identity;
use Careminate\Authorization\Gate;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\OwnedUpload;
use Careminate\Filesystem\Upload\OwnedUploadPolicy;
use Careminate\Filesystem\Upload\PrivateUploadDownload;
use Careminate\Filesystem\Upload\PrivateUploadStorage;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class PrivateUploadDownloadTest extends TestCase
{
    private string $root;
    private PrivateUploadStorage $storage;
    private OwnedUpload $record;
    private PrivateUploadDownload $downloads;
    private string $contents;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/caremi-download-' . bin2hex(random_bytes(12));
        if (!mkdir($this->root, 0700)) {
            throw new \RuntimeException('Test directory could not be created.');
        }
        $this->contents = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf2sAAAAASUVORK5CYII=', true);
        $factory = new Psr17Factory();
        $this->storage = new PrivateUploadStorage($this->root);
        $file = $this->storage->store($factory->createUploadedFile($factory->createStream($this->contents)));
        $this->record = new OwnedUpload($file, 42);
        $registry = new PolicyRegistry();
        $registry->register(OwnedUpload::class, new OwnedUploadPolicy());
        $this->downloads = new PrivateUploadDownload($this->storage, new Gate($registry), $factory, $factory);
    }

    protected function tearDown(): void
    {
        if (isset($this->record)) {
            $path = $this->root . '/' . $this->record->file->key;
            if (is_file($path)) {
                unlink($path);
            }
        }
        if (is_dir($this->root)) {
            rmdir($this->root);
        }
    }

    public function testOwnerDownloadsAsAttachment(): void
    {
        $response = $this->downloads->respond(new Identity(42), $this->record);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame($this->contents, (string) $response->getBody());
        self::assertSame('application/octet-stream', $response->getHeaderLine('Content-Type'));
        self::assertStringStartsWith('attachment;', $response->getHeaderLine('Content-Disposition'));
        self::assertSame('private, no-store', $response->getHeaderLine('Cache-Control'));
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
    }

    public function testGuestAndNonOwnerReceiveNotFound(): void
    {
        self::assertSame(404, $this->downloads->respond(null, $this->record)->getStatusCode());
        self::assertSame(404, $this->downloads->respond(new Identity(7), $this->record)->getStatusCode());
        self::assertSame(404, $this->downloads->respond(new Identity('42'), $this->record)->getStatusCode());
    }

    public function testMissingFileReturnsNotFound(): void
    {
        $this->storage->delete($this->record->file->key);
        self::assertSame(404, $this->downloads->respond(new Identity(42), $this->record)->getStatusCode());
    }

    public function testTamperedFileRejected(): void
    {
        file_put_contents($this->root . '/' . $this->record->file->key, str_repeat('x', strlen($this->contents)));
        $this->expectException(UploadException::class);
        $this->downloads->respond(new Identity(42), $this->record);
    }

    public function testDefaultDenyWithoutResourcePolicy(): void
    {
        $factory = new Psr17Factory();
        $gate = new Gate(new PolicyRegistry());
        $download = new PrivateUploadDownload($this->storage, $gate, $factory, $factory);
        self::assertSame(404, $download->respond(new Identity(42), $this->record)->getStatusCode());
    }
}
