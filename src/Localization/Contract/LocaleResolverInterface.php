<?php

declare(strict_types=1);

namespace Careminate\Localization\Contract;

use Psr\Http\Message\ServerRequestInterface;

interface LocaleResolverInterface
{
    public function resolve(ServerRequestInterface $request): string;
}
