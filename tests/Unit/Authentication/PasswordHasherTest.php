<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authentication;

use Careminate\Authentication\Hashing\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class PasswordHasherTest extends TestCase
{
    public function testVerifiesPassword(): void
    {
        $hasher = new PasswordHasher();
        $hash = $hasher->hash('example password');
        self::assertTrue($hasher->verify('example password', $hash));
        self::assertFalse($hasher->verify('wrong password', $hash));
        self::assertFalse($hasher->needsRehash($hash));
    }
    public function testUsesRandomSalt(): void
    {
        $hasher = new PasswordHasher();
        self::assertNotSame($hasher->hash('example password'), $hasher->hash('example password'));
    }
    public function testRejectsEmptyPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PasswordHasher()->hash('');
    }
    public function testRejectsOversizedPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PasswordHasher()->hash(str_repeat('a', 1025));
    }
}
