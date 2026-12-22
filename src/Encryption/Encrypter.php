<?php

declare(strict_types=1);

namespace Careminate\Encryption;

use Careminate\Encryption\Cipher\SodiumCipher;
use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Encryption\Contract\KeyProviderInterface;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Encryption\Exception\EncryptionException;

final readonly class Encrypter implements EncrypterInterface
{
    public function __construct(private KeyProviderInterface $keys, private SodiumCipher $cipher = new SodiumCipher())
    {
    }

    public function encrypt(#[\SensitiveParameter] string $plaintext, string $context): string
    {
        if (strlen($plaintext) > 1048576) {
            throw new EncryptionException('Plaintext exceeds size limit.');
        }
        self::validateContext($context);
        $key = $this->keys->active();
        $header = 'v1.' . $key->id;
        $binary = $this->cipher->encrypt($plaintext, self::aad($header, $context), $key);
        return $header . '.' . sodium_bin2base64($binary, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public function decrypt(#[\SensitiveParameter] string $payload, string $context): string
    {
        self::validateContext($context);
        if (strlen($payload) > 1398200 || preg_match('/\Av1\.([A-Za-z0-9_-]{1,32})\.([A-Za-z0-9_-]+)\z/', $payload, $parts) !== 1) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        $key = $this->keys->find($parts[1]);
        if ($key === null || $key->id !== $parts[1]) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        try {
            $binary = sodium_base642bin($parts[2], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        if (strlen($binary) < 40 || strlen($binary) > 1048616 || sodium_bin2base64($binary, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING) !== $parts[2]) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        return $this->cipher->decrypt($binary, self::aad('v1.' . $parts[1], $context), $key);
    }

    private static function validateContext(string $context): void
    {
        if ($context === '' || strlen($context) > 1024) {
            throw new EncryptionException('Invalid encryption context.');
        }
    }

    private static function aad(string $header, string $context): string
    {
        return 'Careminate/encryption/' . $header . "\0" . $context;
    }
}
