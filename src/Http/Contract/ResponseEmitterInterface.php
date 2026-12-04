<?php

declare(strict_types=1);

namespace Careminate\Http\Contract;

use Psr\Http\Message\ResponseInterface;

interface ResponseEmitterInterface
{
    public function emit(
        ResponseInterface $response,
        bool $withoutBody = false
    ): void;
}
