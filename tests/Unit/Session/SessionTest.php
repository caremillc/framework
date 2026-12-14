<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Session;

use Careminate\Session\Exception\SessionException;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;
use Careminate\Tests\Fixtures\Session\MemoryStore;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    private MemoryStore $store;
    private SessionManager $manager;
    protected function setUp(): void
    {
        $this->store = new MemoryStore();
        $this->manager = new SessionManager($this->store, new SessionOptions(idleSeconds: 10, absoluteSeconds: 30));
    }
    public function testPersistence(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', 42);
        $s->save();
        self::assertSame(42, $this->manager->start(101)->get('x'));
    }
    public function testNull(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', null);
        self::assertNull($s->get('x', 42));
    }
    public function testFlash(): void
    {
        $s = $this->manager->start(100);
        $s->flash('x', 'ok');
        $s->save();
        $s = $this->manager->start(101);
        self::assertSame('ok', $s->get('x'));
        $s->save();
        self::assertNull($this->manager->start(102)->get('x'));
    }
    public function testIdle(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', 42);
        $s->save();
        self::assertNull($this->manager->start(110)->get('x'));
        self::assertSame(1, $this->store->rotations);
    }
    public function testAbsolute(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', 42);
        $s->save();
        foreach ([109,118,127] as $now) {
            $this->manager->start($now)->save();
        } self::assertNull($this->manager->start(130)->get('x'));
    }
    public function testInvalidation(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', 42);
        $s->invalidate();
        self::assertNull($s->get('x'));
        self::assertSame(1, $this->store->rotations);
    }
    public function testClosed(): void
    {
        $s = $this->manager->start(100);
        $s->save();
        $this->expectException(SessionException::class);
        $s->put('x', 1);
    }
    public function testAbort(): void
    {
        $s = $this->manager->start(100);
        $s->put('x', 42);
        $s->abort();
        self::assertNull($this->manager->start(101)->get('x'));
    }
}
