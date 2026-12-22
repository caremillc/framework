<?php

declare(strict_types=1);

namespace Careminate\Testing\Contract;

use Careminate\Foundation\Application;

interface ApplicationFactoryInterface
{
    public function create(): Application;
}
