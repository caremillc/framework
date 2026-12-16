<?php

declare(strict_types=1);

namespace Careminate\Encryption\Http;

use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Http\Cookie\Contract\CookieJarInterface;
use Careminate\Http\Cookie\Cookie;
use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieOptions;
use Psr\Http\Message\ServerRequestInterface;

final readonly class EncryptedCookies
{
    public function __construct(private EncrypterInterface $encrypter, private CookieFactory $factory, private CookieJarInterface $jar)
    {
    }

    public function create(string $name, #[\SensitiveParameter] string $value, ?int $seconds = null, ?CookieOptions $options = null): Cookie
    {
        Cookie::validateName($name);
        return $this->factory->create($name, $this->encrypter->encrypt($value, 'cookie:' . $name), $seconds, $options);
    }

    public function get(ServerRequestInterface $request, string $name): ?string
    {
        $payload = $this->jar->get($request, $name);
        return $payload === null ? null : $this->encrypter->decrypt($payload, 'cookie:' . $name);
    }
}
