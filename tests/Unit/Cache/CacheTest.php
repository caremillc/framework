<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Cache;

use Careminate\Cache\Cache;
use Careminate\Cache\Exception\InvalidCacheKeyException;
use Careminate\Cache\Store\ArrayStore;
use Careminate\Cache\Store\FileStore;
use Careminate\Cache\Store\NullStore;
use DateInterval;
use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase
{
    public function testMissingAndNull(): void
    {
        $cache = new Cache(new ArrayStore());
        self::assertSame('default', $cache->get('missing', 'default'));
        self::assertTrue($cache->set('null', null));
        self::assertTrue($cache->has('null'));
        self::assertNull($cache->get('null', 'default'));
    }

    public function testExpiration(): void
    {
        $store = new ArrayStore();
        $cache = new Cache($store, static fn (): int => 100);
        self::assertTrue($cache->set('item', 'value', 10));
        $later = new Cache($store, static fn (): int => 110);
        self::assertFalse($later->has('item'));
    }

    public function testDateInterval(): void
    {
        $store = new ArrayStore();
        $cache = new Cache($store, static fn (): int => 100);
        self::assertTrue($cache->set('item', 42, new DateInterval('PT10S')));
        self::assertSame(42, (new Cache($store, static fn (): int => 109))->get('item'));
        self::assertNull((new Cache($store, static fn (): int => 110))->get('item'));
    }

    public function testNonPositiveTtlDeletes(): void
    {
        $cache = new Cache(new ArrayStore());
        self::assertTrue($cache->set('item', 1));
        self::assertTrue($cache->set('item', 2, 0));
        self::assertFalse($cache->has('item'));
        self::assertTrue($cache->set('item', 1));
        self::assertTrue($cache->set('item', 2, -1));
        self::assertFalse($cache->has('item'));
    }

    public function testBulkOperations(): void
    {
        $cache = new Cache(new ArrayStore());
        self::assertTrue($cache->setMultiple(['a' => false, 'b' => [1, 2]]));
        self::assertSame(['a' => false, 'b' => [1, 2], 'c' => 'miss'], $cache->getMultiple(['a', 'b', 'c'], 'miss'));
        self::assertTrue($cache->deleteMultiple(['a', 'b']));
        self::assertFalse($cache->has('a'));
    }

    public function testRememberCachesNull(): void
    {
        $cache = new Cache(new ArrayStore());
        self::assertNull($cache->remember('item', static fn (): mixed => null));
        self::assertNull($cache->remember('item', static fn (): string => 'unexpected'));
    }

    public function testInvalidKey(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        (new Cache(new ArrayStore()))->get('invalid/key');
    }

    public function testInvalidBatchDoesNotPartiallyWrite(): void
    {
        $cache = new Cache(new ArrayStore());
        try {
            $cache->setMultiple(['valid' => 1, 'invalid/key' => 2]);
            self::fail('Expected invalid key exception.');
        } catch (InvalidCacheKeyException) {
            self::assertFalse($cache->has('valid'));
        }
    }

    public function testNullStore(): void
    {
        $cache = new Cache(new NullStore());
        self::assertFalse($cache->set('item', 1));
        self::assertSame('default', $cache->get('item', 'default'));
        self::assertTrue($cache->clear());
    }

    public function testObjectValuesAreSnapshots(): void
    {
        $cache = new Cache(new ArrayStore());
        $value = (object) ['name' => 'original'];
        self::assertTrue($cache->set('object', $value));
        $value->name = 'changed';
        self::assertEquals((object) ['name' => 'original'], $cache->get('object'));
    }

    public function testFilePersistenceAndIsolation(): void
    {
        $directory = sys_get_temp_dir() . '/careminate-cache-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory));
        try {
            $first = new Cache(new FileStore($directory));
            $second = new Cache(new FileStore($directory));
            self::assertTrue($first->set('item', ['value' => null]));
            self::assertSame(['value' => null], $second->get('item'));
            self::assertTrue($second->clear());
            self::assertFalse($first->has('item'));
        } finally {
            foreach (['cache.json', 'cache.tmp', 'cache.lock'] as $file) {
                if (is_file($directory . '/' . $file)) {
                    unlink($directory . '/' . $file);
                }
            }
            rmdir($directory);
        }
    }

    public function testCorruptFileIsMissAndFailedWrite(): void
    {
        $directory = sys_get_temp_dir() . '/careminate-cache-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory));
        try {
            self::assertNotFalse(file_put_contents($directory . '/cache.json', '{'));
            $cache = new Cache(new FileStore($directory));
            self::assertSame('default', $cache->get('item', 'default'));
            self::assertFalse($cache->set('item', 1));
            self::assertTrue($cache->clear());
            self::assertTrue($cache->set('item', 1));
        } finally {
            foreach (['cache.json', 'cache.tmp', 'cache.lock'] as $file) {
                if (is_file($directory . '/' . $file)) {
                    unlink($directory . '/' . $file);
                }
            }
            rmdir($directory);
        }
    }
}
