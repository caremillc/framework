<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Http;

use Psr\Http\Message\ServerRequestInterface;

final class ClientIdentifier
{
    public function resolve(ServerRequestInterface $request): string
    {
        $address = $request->getServerParams()['REMOTE_ADDR'] ?? null;
        if (!is_string($address) || filter_var($address, FILTER_VALIDATE_IP) === false) {
            return 'unknown';
        }
        $packed = inet_pton($address);
        if ($packed === false) {
            return 'unknown';
        }
        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $packed = substr($packed, 12);
        }
        return bin2hex($packed);
    }
}
