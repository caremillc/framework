<?php

declare(strict_types=1);

namespace Careminate\Http\Contract;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

interface KernelInterface extends RequestHandlerInterface
{
    /**
     * Process an HTTP request and return its response.
     */
    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface;

    /**
     * Capture, process and emit the current HTTP request.
     */
    public function run(): void;
}
