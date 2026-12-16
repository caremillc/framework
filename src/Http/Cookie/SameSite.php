<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

enum SameSite: string
{
    case Lax = 'Lax';
    case Strict = 'Strict';
    case None = 'None';
}
