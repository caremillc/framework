<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem\Upload;

use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\Exception\UploadNotFoundException;
use Careminate\Filesystem\Upload\PrivateUploadStorage;
use Careminate\Filesystem\Upload\StorageKey;
use Careminate\Filesystem\Upload\UploadPolicy;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;

final class PrivateUploadStorageTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/caremi-upload-' . bin2hex(random_bytes(12));
        if (!mkdir($this->root, 0700)) {
            throw new \RuntimeException('Test directory could not be created.');
        }
    }

    protected function tearDown(): void
    {
        $entries = scandir($this->root);
        if ($entries !== false) {
            foreach ($entries as $entry) {
                if ($entry !== '.' && $entry !== '..') {
                    unlink($this->root . '/' . $entry);
                }
            }
        }
        rmdir($this->root);
    }

    private function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf2sAAAAASUVORK5CYII=', true);
    }

    private function upload(string $contents, int $error = UPLOAD_ERR_OK): UploadedFileInterface
    {
        $factory = new Psr17Factory();
        return $factory->createUploadedFile($factory->createStream($contents), strlen($contents), $error, '../client.php', 'application/x-httpd-php');
    }

    public function testStoresDetectedTypeInsteadOfClientFilename(): void
    {
        $storage = new PrivateUploadStorage($this->root);
        $contents = $this->png();
        $saved = $storage->store($this->upload($contents));
        self::assertMatchesRegularExpression('/\A[0-9a-f]{32}\.png\z/', $saved->key);
        self::assertSame('image/png', $saved->mime);
        self::assertSame(strlen($contents), $saved->size);
        self::assertSame(hash('sha256', $contents), $saved->sha256);
        self::assertSame($contents, $storage->read($saved->key));
        self::assertSame(['.', '..', $saved->key], scandir($this->root));
    }

    public function testDeletesOnlyValidatedKey(): void
    {
        $storage = new PrivateUploadStorage($this->root);
        $saved = $storage->store($this->upload($this->png()));
        self::assertTrue($storage->delete($saved->key));
        self::assertFalse($storage->delete($saved->key));
    }

    public function testRejectedUploadLeavesNoTemporaryFile(): void
    {
        $storage = new PrivateUploadStorage($this->root);
        try {
            $storage->store($this->upload('<?php echo "not an image";'));
            self::fail('Invalid upload accepted.');
        } catch (UploadException) {
            self::assertSame(['.', '..'], scandir($this->root));
        }
    }

    public function testFailedUploadNeverReadsStream(): void
    {
        $upload = $this->createMock(UploadedFileInterface::class);
        $upload->method('getError')->willReturn(UPLOAD_ERR_PARTIAL);
        $upload->expects(self::never())->method('getStream');
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root)->store($upload);
    }

    public function testRejectsDeclaredOversizedUpload(): void
    {
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root, new UploadPolicy(4))->store($this->upload($this->png()));
    }

    public function testMeasuresActualStreamEvenWhenSizeUnknown(): void
    {
        $upload = $this->createStub(UploadedFileInterface::class);
        $upload->method('getError')->willReturn(UPLOAD_ERR_OK);
        $upload->method('getSize')->willReturn(null);
        $upload->method('getStream')->willReturn(new Psr17Factory()->createStream($this->png()));
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root, new UploadPolicy(4))->store($upload);
    }

    public function testRejectsMismatchedDeclaredSize(): void
    {
        $upload = $this->createStub(UploadedFileInterface::class);
        $upload->method('getError')->willReturn(UPLOAD_ERR_OK);
        $upload->method('getSize')->willReturn(1);
        $upload->method('getStream')->willReturn(new Psr17Factory()->createStream($this->png()));
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root)->store($upload);
    }

    public function testPolicyCanRestrictMediaTypes(): void
    {
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root, new UploadPolicy(2097152, ['application/pdf']))
            ->store($this->upload($this->png()));
    }

    public function testMissingKeyRejected(): void
    {
        $this->expectException(UploadNotFoundException::class);
        new PrivateUploadStorage($this->root)->read(StorageKey::generate('png'));
    }

    public function testSymlinkRejectedWhereSupported(): void
    {
        $target = $this->root . '/target';
        file_put_contents($target, 'example');
        $key = StorageKey::generate('png');
        if (!@symlink($target, $this->root . '/' . $key)) {
            self::markTestSkipped('Symbolic links are unavailable.');
        }
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root)->read($key);
    }

    public function testTraversalRejectedBeforeFilesystemAccess(): void
    {
        $this->expectException(UploadException::class);
        new PrivateUploadStorage($this->root)->read('../secret.pdf');
    }
}
