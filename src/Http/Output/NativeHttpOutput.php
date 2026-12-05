<?php

declare(strict_types=1);

namespace Careminate\Http\Output;

use Careminate\Http\Contract\HttpOutputInterface;

final class NativeHttpOutput implements HttpOutputInterface
{
    public function headersSent(): bool
    {
        return headers_sent();
    }

    public function setStatusCode(int $status): void
    {
        http_response_code($status);
    }

    public function sendHeader(
        string $name,
        string $value,
        bool $replace = true
    ): void {
        header(
            $name . ': ' . $value,
            $replace
        );
    }

    public function removeHeader(string $name): void
    {
        header_remove($name);
    }

    public function write(string $content): void
    {
        echo $content;
    }

    public function isClientDisconnected(): bool
    {
        return connection_aborted() !== 0;
    }
}
