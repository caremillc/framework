<?php

declare(strict_types=1);

namespace Careminate\View\Contract;

interface ViewInterface
{
    public function render(): string;
}
