<?php

declare(strict_types=1);

namespace Careminate\Http\Contract;

interface HttpOutputInterface
{
    public function headersSent(): bool;

    public function setStatusCode(int $status): void;

    public function sendHeader(
        string $name,
        string $value,
        bool $replace = true
    ): void;

    public function removeHeader(string $name): void;

    public function write(string $content): void;

    public function isClientDisconnected(): bool;
}
