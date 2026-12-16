<?php

declare(strict_types=1);

namespace Careminate\Encryption;

use Careminate\Encryption\Contract\KeyProviderInterface;
use Careminate\Encryption\Exception\EncryptionException;

final readonly class KeyRing implements KeyProviderInterface
{
    /** @var array<string, EncryptionKey> */
    private array $keys;

    public function __construct(private EncryptionKey $current, EncryptionKey ...$previous)
    {
        $keys = ['k.' . $current->id => $current];
        foreach ($previous as $key) {
            $index = 'k.' . $key->id;
            if (isset($keys[$index])) {
                throw new EncryptionException('Duplicate encryption key identifier.');
            }
            $keys[$index] = $key;
        }
        $this->keys = $keys;
    }

    public function active(): EncryptionKey
    {
        return $this->current;
    }

    public function find(string $id): ?EncryptionKey
    {
        return $this->keys['k.' . $id] ?? null;
    }
}
