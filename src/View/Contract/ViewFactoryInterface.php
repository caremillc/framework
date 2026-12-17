<?php

declare(strict_types=1);

namespace Careminate\View\Contract;

interface ViewFactoryInterface
{
    /** @param array<string, mixed> $data */
    public function make(string $name, array $data = []): ViewInterface;
    /** @param array<string, mixed> $data */
    public function render(string $name, array $data = []): string;
    public function share(string $key, mixed $value): void;
}
