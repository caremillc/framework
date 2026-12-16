<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Encryption;

use Careminate\Encryption\Encrypter;
use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Encryption\Exception\EncryptionException;
use Careminate\Encryption\KeyRing;
use PHPUnit\Framework\TestCase;

final class EncrypterTest extends TestCase
{
    private function encrypter(): Encrypter
    {
        return new Encrypter(new KeyRing(EncryptionKey::generate('k1')));
    }
    public function testRoundTrip(): void
    {
        $e = $this->encrypter();
        self::assertSame("hello\0world", $e->decrypt($e->encrypt("hello\0world", 'test'), 'test'));
    }
    public function testEmpty(): void
    {
        $e = $this->encrypter();
        self::assertSame('', $e->decrypt($e->encrypt('', 'test'), 'test'));
    }
    public function testRandomNonce(): void
    {
        $e = $this->encrypter();
        self::assertNotSame($e->encrypt('value', 'test'), $e->encrypt('value', 'test'));
    }
    public function testContextMismatch(): void
    {
        $e = $this->encrypter();
        $this->expectException(DecryptionException::class);
        $e->decrypt($e->encrypt('value', 'one'), 'two');
    }
    public function testTampering(): void
    {
        $e = $this->encrypter();
        $p = $e->encrypt('value', 'test');
        $p[6] = $p[6] === 'A' ? 'B' : 'A';
        $this->expectException(DecryptionException::class);
        $e->decrypt($p, 'test');
    }
    public function testRotation(): void
    {
        $old = EncryptionKey::generate('old');
        $p = (new Encrypter(new KeyRing($old)))->encrypt('value', 'test');
        $e = new Encrypter(new KeyRing(EncryptionKey::generate('new'), $old));
        self::assertSame('value', $e->decrypt($p, 'test'));
        self::assertStringStartsWith('v1.new.', $e->encrypt('value', 'test'));
    }
    public function testUnknownKey(): void
    {
        $p = $this->encrypter()->encrypt('value', 'test');
        $this->expectException(DecryptionException::class);
        (new Encrypter(new KeyRing(EncryptionKey::generate('other'))))->decrypt($p, 'test');
    }
    public function testInvalidKey(): void
    {
        $this->expectException(EncryptionException::class);
        new EncryptionKey('k1', 'short');
    }
    public function testDuplicateId(): void
    {
        $this->expectException(EncryptionException::class);
        new KeyRing(EncryptionKey::generate('k1'), EncryptionKey::generate('k1'));
    }
    public function testMalformed(): void
    {
        $this->expectException(DecryptionException::class);
        $this->encrypter()->decrypt('v2.k1.invalid', 'test');
    }
    public function testKeyExport(): void
    {
        $key = EncryptionKey::generate('k1');
        self::assertSame($key->bytes(), EncryptionKey::fromBase64('k1', $key->export())->bytes());
    }
}
