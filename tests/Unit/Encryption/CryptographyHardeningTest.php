<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Encryption;

use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\Encrypter;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Encryption\Exception\EncryptionException;
use Careminate\Encryption\KeyRing;
use PHPUnit\Framework\TestCase;

final class CryptographyHardeningTest extends TestCase
{
    public function testRejectsZeroKey(): void
    {
        $this->expectException(EncryptionException::class);
        new EncryptionKey('zero', str_repeat("\0", 32));
    }

    public function testRejectsNonCanonicalBase64(): void
    {
        $key = EncryptionKey::generate('old');
        $this->expectException(EncryptionException::class);
        EncryptionKey::fromBase64('old', rtrim($key->export(), '='));
    }

    public function testRejectsRepeatedKeyMaterialUnderDifferentIdentifiers(): void
    {
        $key = EncryptionKey::generate('old');
        $this->expectException(EncryptionException::class);
        new KeyRing(EncryptionKey::fromBase64('new', $key->export()), $key);
    }

    public function testRejectsExcessHistoricalKeys(): void
    {
        $previous = [];
        for ($i = 0; $i < 17; $i++) {
            $previous[] = EncryptionKey::generate('old' . $i);
        }
        $this->expectException(EncryptionException::class);
        new KeyRing(EncryptionKey::generate('active'), ...$previous);
    }

    public function testPreviousCiphertextStillDecryptsAfterRotation(): void
    {
        $old = EncryptionKey::generate('old');
        $active = EncryptionKey::generate('new');
        $payload = new Encrypter(new KeyRing($old))->encrypt('example', 'scope');
        $rotated = new Encrypter(new KeyRing($active, $old));
        self::assertSame('example', $rotated->decrypt($payload, 'scope'));
        self::assertStringStartsWith('v1.new.', $rotated->encrypt('example', 'scope'));
    }

    public function testRetiredKeyIsRejected(): void
    {
        $payload = new Encrypter(new KeyRing(EncryptionKey::generate('old')))->encrypt('example', 'scope');
        $this->expectException(DecryptionException::class);
        new Encrypter(new KeyRing(EncryptionKey::generate('new')))->decrypt($payload, 'scope');
    }

    public function testTamperedAuthenticationTagIsRejected(): void
    {
        $encrypter = new Encrypter(new KeyRing(EncryptionKey::generate('key')));
        $payload = $encrypter->encrypt('example', 'scope');
        $parts = explode('.', $payload);
        $binary = sodium_base642bin($parts[2], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        $index = strlen($binary) - 1;
        $binary[$index] = chr(ord($binary[$index]) ^ 1);
        $parts[2] = sodium_bin2base64($binary, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);

        $this->expectException(DecryptionException::class);
        $encrypter->decrypt(implode('.', $parts), 'scope');
    }

    public function testKeyDebugInfoExcludesMaterial(): void
    {
        $key = EncryptionKey::generate('active');
        self::assertSame(['id' => 'active'], $key->__debugInfo());
        $this->expectException(EncryptionException::class);
        serialize($key);
    }
}
