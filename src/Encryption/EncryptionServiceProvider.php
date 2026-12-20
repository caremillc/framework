<?php

declare(strict_types=1);

namespace Careminate\Encryption;

use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Encryption\Contract\KeyProviderInterface;
use Careminate\Encryption\Exception\EncryptionException;
use Careminate\Foundation\ServiceProvider;
use Psr\Container\ContainerInterface;

final class EncryptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $config = $this->application()->config();
        $container->singleton(KeyRing::class, static function (ContainerInterface $c) use ($config): KeyRing {
            $id = $config->get('encryption.active_id');
            $encoded = $config->get('encryption.key');
            $previous = $config->get('encryption.previous', []);
            if (!is_string($id) || !is_string($encoded) || !is_array($previous) || count($previous) > 16) {
                throw new EncryptionException('Invalid encryption configuration.');
            }
            $keys = [];
            foreach ($previous as $oldId => $oldKey) {
                if (!is_string($oldKey)) {
                    throw new EncryptionException('Invalid encryption configuration.');
                }
                $keys[] = EncryptionKey::fromBase64((string) $oldId, $oldKey);
            }
            return new KeyRing(EncryptionKey::fromBase64($id, $encoded), ...$keys);
        });
        $container->alias(KeyProviderInterface::class, KeyRing::class);
        $container->singleton(Encrypter::class, static function (ContainerInterface $c): Encrypter {
            $keys = $c->get(KeyProviderInterface::class);
            if (!$keys instanceof KeyProviderInterface) {
                throw new EncryptionException('Invalid key provider binding.');
            }
            return new Encrypter($keys);
        });
        $container->alias(EncrypterInterface::class, Encrypter::class);
        $container->alias('encrypter', Encrypter::class);
    }
}
