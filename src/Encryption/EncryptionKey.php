<?php

declare(strict_types=1);

namespace Careminate\Encryption;

use Careminate\Encryption\Exception\EncryptionException;

final readonly class EncryptionKey
{
    public function __construct(public string $id, #[\SensitiveParameter] private string $bytes)
    {
        if (preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $id) !== 1 || strlen($bytes) !== 32 || $bytes === str_repeat("\0", 32)) {
            throw new EncryptionException('Invalid encryption key.');
        }
    }

    public static function generate(string $id): self
    {
        return new self($id, random_bytes(32));
    }

    public static function fromBase64(string $id, #[\SensitiveParameter] string $encoded): self
    {
        if (strlen($encoded) !== 44) {
            throw new EncryptionException('Invalid encryption key encoding.');
        }
        $bytes = base64_decode($encoded, true);
        if ($bytes === false || base64_encode($bytes) !== $encoded) {
            throw new EncryptionException('Invalid encryption key encoding.');
        }
        return new self($id, $bytes);
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function export(): string
    {
        return base64_encode($this->bytes);
    }

    /** @return array{id: string} */
    public function __debugInfo(): array
    {
        return ['id' => $this->id];
    }

    public function __serialize(): never
    {
        throw new EncryptionException('Key serialization is prohibited.');
    }

    /** @param array<array-key, mixed> $data */
    public function __unserialize(array $data): never
    {
        throw new EncryptionException('Key deserialization is prohibited.');
    }
}
