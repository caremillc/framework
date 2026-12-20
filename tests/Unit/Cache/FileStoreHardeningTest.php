<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Cache;

use Careminate\Cache\Cache;
use Careminate\Cache\Store\FileStore;
use PHPUnit\Framework\TestCase;

final class FileStoreHardeningTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/cache-hardening-' . bin2hex(random_bytes(12));
        if (!mkdir($this->directory, 0700)) {
            throw new \RuntimeException('Test cache directory could not be created.');
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            if (is_dir($path) && !is_link($path)) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($this->directory);
    }

    public function testAtomicSnapshotLeavesNoTemporaryFile(): void
    {
        $first = new Cache(new FileStore($this->directory));
        self::assertTrue($first->set('key', ['value' => 42]));
        self::assertSame(['value' => 42], new Cache(new FileStore($this->directory))->get('key'));
        self::assertSame([], glob($this->directory . '/*.tmp'));
    }

    public function testDirectoryCannotBeUsedAsSnapshot(): void
    {
        mkdir($this->directory . '/cache.json');
        $cache = new Cache(new FileStore($this->directory));
        self::assertSame('miss', $cache->get('key', 'miss'));
        self::assertFalse($cache->set('key', 'value'));
    }

    public function testSymbolicLinkSnapshotRejectedWhereSupported(): void
    {
        $target = $this->directory . '/target';
        file_put_contents($target, 'unchanged');
        if (!@symlink($target, $this->directory . '/cache.json')) {
            self::markTestSkipped('Symbolic links are unavailable.');
        }
        $cache = new Cache(new FileStore($this->directory));
        self::assertFalse($cache->set('key', 'value'));
        self::assertFalse($cache->clear());
        self::assertSame('unchanged', file_get_contents($target));
    }
}
