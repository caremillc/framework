<?php

declare(strict_types=1);

namespace Careminate\Foundation;

enum ApplicationState
{
    case REGISTERING;
    case BOOTING;
    case BOOTED;
    case FAILED;
}
