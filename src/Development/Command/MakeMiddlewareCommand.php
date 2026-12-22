<?php

declare(strict_types=1);

namespace Careminate\Development\Command;

use Careminate\Development\GeneratorKind;

final class MakeMiddlewareCommand extends GeneratorCommand
{
    protected static function kind(): GeneratorKind
    {
        return GeneratorKind::Middleware;
    }
}
