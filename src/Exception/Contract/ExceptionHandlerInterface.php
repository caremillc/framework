<?php

declare(strict_types=1);

namespace Careminate\Exception\Contract;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

interface ExceptionHandlerInterface
{
    public function report(Throwable $exception): void;

    public function render(
        Throwable $exception,
        ?ServerRequestInterface $request = null
    ): ResponseInterface;

    public function handle(
        Throwable $exception,
        ?ServerRequestInterface $request = null
    ): ResponseInterface;
}
