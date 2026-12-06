<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Filesystem;

use Careminate\Filesystem\Adapter\LocalAdapter;
use Careminate\Filesystem\Exception\FileNotFoundException;
use Careminate\Filesystem\Exception\FilesystemException;
use Careminate\Filesystem\Exception\InvalidPathException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LocalAdapterTest extends TestCase
{
    private string $root;

    private LocalAdapter $adapter;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir()
            . '/careminate-fs-'
            . bin2hex(random_bytes(12));

        if (!mkdir($this->root, 0700)) {
            throw new RuntimeException(
                'Unable to create test storage root.'
            );
        }

        $this->adapter = new LocalAdapter(
            $this->root
        );
    }

    protected function tearDown(): void
    {
        if (
            isset($this->root)
            && is_dir($this->root)
        ) {
            $this->removeTree($this->root);
        }
    }

    private function removeTree(
        string $directory
    ): void {
        $entries = scandir($directory);

        if ($entries === false) {
            throw new RuntimeException(
                'Unable to inspect test directory.'
            );
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . '/' . $entry;

            if (is_link($path) || !is_dir($path)) {
                if (!unlink($path)) {
                    throw new RuntimeException(
                        'Unable to remove test file.'
                    );
                }

                continue;
            }

            $this->removeTree($path);
        }

        if (!rmdir($directory)) {
            throw new RuntimeException(
                'Unable to remove test directory.'
            );
        }
    }

    public function testWritesAndReadsFile(): void
    {
        $this->adapter->write(
            'example.txt',
            'Careminate'
        );

        self::assertTrue(
            $this->adapter->exists('example.txt')
        );

        self::assertSame(
            'Careminate',
            $this->adapter->read('example.txt')
        );
    }

    public function testCreatesMissingParentDirectories(): void
    {
        $this->adapter->write(
            'reports/2026/example.txt',
            'Report'
        );

        self::assertTrue(
            $this->adapter->isDirectory(
                'reports/2026'
            )
        );

        self::assertSame(
            'Report',
            $this->adapter->read(
                'reports/2026/example.txt'
            )
        );
    }

    public function testOverwritesExistingFile(): void
    {
        $this->adapter->write(
            'example.txt',
            'Original contents'
        );

        $this->adapter->write(
            'example.txt',
            'New'
        );

        self::assertSame(
            'New',
            $this->adapter->read('example.txt')
        );
    }

    public function testAppendsToExistingFile(): void
    {
        $this->adapter->write(
            'example.txt',
            'First'
        );

        $this->adapter->append(
            'example.txt',
            'Second'
        );

        self::assertSame(
            'FirstSecond',
            $this->adapter->read('example.txt')
        );
    }

    public function testAppendCreatesMissingFile(): void
    {
        $this->adapter->append(
            'example.txt',
            'Created'
        );

        self::assertSame(
            'Created',
            $this->adapter->read('example.txt')
        );
    }

    public function testPreservesBinaryContents(): void
    {
        $contents = "ABC\x00\xFFDEF";

        $this->adapter->write(
            'example.bin',
            $contents
        );

        self::assertSame(
            $contents,
            $this->adapter->read('example.bin')
        );

        self::assertSame(
            8,
            $this->adapter->size('example.bin')
        );
    }

    public function testWritesEmptyFile(): void
    {
        $this->adapter->write(
            'empty.txt',
            ''
        );

        self::assertTrue(
            $this->adapter->isFile('empty.txt')
        );

        self::assertSame(
            0,
            $this->adapter->size('empty.txt')
        );
    }

    public function testReturnsFalseForMissingPath(): void
    {
        self::assertFalse(
            $this->adapter->exists('missing.txt')
        );

        self::assertFalse(
            $this->adapter->isFile('missing.txt')
        );

        self::assertFalse(
            $this->adapter->isDirectory('missing')
        );
    }

    public function testRejectsReadingMissingFile(): void
    {
        $this->expectException(
            FileNotFoundException::class
        );

        $this->adapter->read('missing.txt');
    }

    public function testCreatesDirectory(): void
    {
        $this->adapter->createDirectory(
            'reports/archive'
        );

        $this->adapter->createDirectory(
            'reports/archive'
        );

        self::assertTrue(
            $this->adapter->isDirectory(
                'reports/archive'
            )
        );

        self::assertFalse(
            $this->adapter->isFile(
                'reports/archive'
            )
        );
    }

    public function testListsRootDirectory(): void
    {
        $this->adapter->write('b.txt', 'B');
        $this->adapter->write('a.txt', 'A');
        $this->adapter->createDirectory('reports');

        self::assertSame(
            ['a.txt', 'b.txt', 'reports'],
            $this->adapter->listing()
        );
    }

    public function testListsNestedDirectory(): void
    {
        $this->adapter->write(
            'reports/b.txt',
            'B'
        );

        $this->adapter->write(
            'reports/a.txt',
            'A'
        );

        self::assertSame(
            [
                'reports/a.txt',
                'reports/b.txt',
            ],
            $this->adapter->listing('reports')
        );
    }

    public function testReturnsFileModificationTime(): void
    {
        $this->adapter->write(
            'example.txt',
            'Example'
        );

        self::assertGreaterThan(
            0,
            $this->adapter->lastModified(
                'example.txt'
            )
        );
    }

    public function testCopiesFile(): void
    {
        $this->adapter->write(
            'source.txt',
            'Example'
        );

        $this->adapter->copy(
            'source.txt',
            'archive/copy.txt'
        );

        self::assertTrue(
            $this->adapter->exists('source.txt')
        );

        self::assertSame(
            'Example',
            $this->adapter->read(
                'archive/copy.txt'
            )
        );
    }

    public function testRejectsCopyToExistingFile(): void
    {
        $this->adapter->write('source.txt', 'Source');
        $this->adapter->write('target.txt', 'Target');

        $this->expectException(
            FilesystemException::class
        );

        $this->adapter->copy(
            'source.txt',
            'target.txt'
        );
    }

    public function testMovesFile(): void
    {
        $this->adapter->write(
            'source.txt',
            'Example'
        );

        $this->adapter->move(
            'source.txt',
            'archive/moved.txt'
        );

        self::assertFalse(
            $this->adapter->exists('source.txt')
        );

        self::assertSame(
            'Example',
            $this->adapter->read(
                'archive/moved.txt'
            )
        );
    }

    public function testRejectsMoveToExistingFile(): void
    {
        $this->adapter->write('source.txt', 'Source');
        $this->adapter->write('target.txt', 'Target');

        $this->expectException(
            FilesystemException::class
        );

        $this->adapter->move(
            'source.txt',
            'target.txt'
        );
    }

    public function testDeletesFileIdempotently(): void
    {
        $this->adapter->write(
            'example.txt',
            'Example'
        );

        $this->adapter->delete('example.txt');
        $this->adapter->delete('example.txt');

        self::assertFalse(
            $this->adapter->exists('example.txt')
        );
    }

    public function testDeletesEmptyDirectory(): void
    {
        $this->adapter->createDirectory('empty');

        $this->adapter->deleteDirectory('empty');

        self::assertFalse(
            $this->adapter->exists('empty')
        );
    }

    public function testRejectsNonEmptyDirectoryDeletion(): void
    {
        $this->adapter->write(
            'reports/example.txt',
            'Example'
        );

        $this->expectException(
            FilesystemException::class
        );

        $this->adapter->deleteDirectory(
            'reports'
        );
    }

    public function testRejectsRootDeletion(): void
    {
        $this->expectException(
            InvalidPathException::class
        );

        $this->adapter->deleteDirectory('');
    }

    public function testRejectsTraversal(): void
    {
        $this->expectException(
            InvalidPathException::class
        );

        $this->adapter->write(
            '../outside.txt',
            'Invalid'
        );
    }

    public function testReadsFileStream(): void
    {
        $this->adapter->write(
            'example.txt',
            'Stream contents'
        );

        $stream = $this->adapter->readStream(
            'example.txt'
        );

        try {
            self::assertSame(
                'Stream contents',
                stream_get_contents($stream)
            );
        } finally {
            fclose($stream);
        }
    }


    public function testWritesFileFromStream(): void
    {
        $stream = fopen(
            'php://temp',
            'w+b'
        );

        if ($stream === false) {
            self::fail(
                'Unable to create test stream.'
            );
        }

        try {
            $contents = str_repeat(
                'Careminate',
                2000
            );

            fwrite($stream, $contents);
            rewind($stream);

            $this->adapter->writeStream(
                'stream.bin',
                $stream
            );

            self::assertSame(
                $contents,
                $this->adapter->read('stream.bin')
            );

            self::assertTrue(
                rewind($stream)
            );

            self::assertSame(
                $contents,
                stream_get_contents($stream)
            );
        } finally {
            fclose($stream);
        }
    }


    public function testRejectsSymbolicLink(): void
    {
        $this->adapter->write(
            'source.txt',
            'Example'
        );

        $link = $this->root . '/linked.txt';

        if (
            !function_exists('symlink')
            || !@symlink(
                $this->root . '/source.txt',
                $link
            )
        ) {
            self::markTestSkipped(
                'Symbolic links are unavailable.'
            );
        }

        $this->expectException(
            InvalidPathException::class
        );

        $this->adapter->read('linked.txt');
    }

    public function testRejectsMissingStorageRoot(): void
    {
        $this->expectException(
            FilesystemException::class
        );

        new LocalAdapter(
            $this->root . '/missing'
        );
    }
}
