<?php

declare(strict_types=1);

namespace Careminate\Encryption\Cipher;

use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\Exception\DecryptionException;

final class SodiumCipher
{
    public function encrypt(#[\SensitiveParameter] string $plaintext, string $aad, EncryptionKey $key): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        return $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $aad, $nonce, $key->bytes());
    }

    public function decrypt(#[\SensitiveParameter] string $binary, string $aad, EncryptionKey $key): string
    {
        if (strlen($binary) < 40) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($binary, 24), $aad, substr($binary, 0, 24), $key->bytes());
        if ($plaintext === false) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        return $plaintext;
    }
}
