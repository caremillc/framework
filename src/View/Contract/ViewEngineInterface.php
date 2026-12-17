<?php

declare(strict_types=1);

namespace Careminate\View\Contract;

interface ViewEngineInterface
{
    /** @param array<string, mixed> $data */
    public function render(string $name, array $data = []): string;
}
