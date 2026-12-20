<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Cache;

use Careminate\Cache\Cache;
use Careminate\Cache\CacheItem;
use Careminate\Cache\Exception\InvalidCacheKeyException;
use Careminate\Cache\NamespacedCache;
use Careminate\Cache\Store\ArrayStore;
use Careminate\Tests\Fixtures\Cache\CacheHookProbe;
use PHPUnit\Framework\TestCase;

final class CacheHardeningTest extends TestCase
{
    public function testSafeValuesRoundTripWithOriginalTypes(): void
    {
        $cache = new Cache(new ArrayStore());
        $value = ['binary' => "\0\xff", 5 => 1.0, 'false' => false, 'null' => null, 'list' => [1, 2]];
        self::assertTrue($cache->set('value', $value));
        self::assertSame($value, $cache->get('value'));
    }

    public function testPlainObjectSnapshotIsPreserved(): void
    {
        $cache = new Cache(new ArrayStore());
        $value = (object) ['title' => 'before'];
        self::assertTrue($cache->set('object', $value));
        $value->title = 'after';
        self::assertEquals((object) ['title' => 'before'], $cache->get('object'));
    }

    public function testCustomObjectRejectedWithoutSerializationHook(): void
    {
        CacheHookProbe::$calls = 0;
        $cache = new Cache(new ArrayStore());
        self::assertFalse($cache->set('object', new CacheHookProbe()));
        self::assertSame(0, CacheHookProbe::$calls);
        self::assertFalse($cache->has('object'));
    }

    public function testLegacyObjectPayloadIsMissWithoutWakeup(): void
    {
        CacheHookProbe::$calls = 0;
        $class = CacheHookProbe::class;
        $payload = sprintf('O:%d:"%s":0:{}', strlen($class), $class);
        $store = new ArrayStore();
        $store->write('legacy', new CacheItem($payload, null), 100);
        $cache = new Cache($store, static fn (): int => 100);
        self::assertSame('miss', $cache->get('legacy', 'miss'));
        self::assertFalse($cache->has('legacy'));
        self::assertSame(0, CacheHookProbe::$calls);
    }

    public function testMalformedTaggedPayloadIsMiss(): void
    {
        $store = new ArrayStore();
        $store->write('bad', new CacheItem('c1:["i","not-an-integer"]', null), 100);
        $cache = new Cache($store, static fn (): int => 100);
        self::assertSame('miss', $cache->get('bad', 'miss'));
        self::assertFalse($cache->has('bad'));
    }

    public function testOversizedPayloadRejected(): void
    {
        self::assertFalse(new Cache(new ArrayStore())->set('large', str_repeat('a', 1048577)));
    }

    public function testRecursiveArrayRejected(): void
    {
        $value = [];
        $value['self'] = &$value;
        self::assertFalse(new Cache(new ArrayStore())->set('recursive', $value));
    }

    public function testNamespaceIsolationAndExactDeletion(): void
    {
        $cache = new Cache(new ArrayStore());
        $first = new NamespacedCache($cache, 'tenant.1');
        $second = new NamespacedCache($cache, 'tenant.2');
        self::assertTrue($first->set('records', 'one'));
        self::assertTrue($second->set('records', 'two'));
        self::assertSame('one', $first->get('records'));
        self::assertSame('two', $second->get('records'));
        self::assertTrue($first->delete('records'));
        self::assertFalse($first->has('records'));
        self::assertSame('two', $second->get('records'));
    }

    public function testNamespaceRejectsInvalidName(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        new NamespacedCache(new Cache(new ArrayStore()), '../tenant');
    }

    public function testValidNullRemainsPresent(): void
    {
        $cache = new Cache(new ArrayStore());
        self::assertTrue($cache->set('null', null));
        self::assertTrue($cache->has('null'));
        self::assertNull($cache->get('null', 'miss'));
    }
}
