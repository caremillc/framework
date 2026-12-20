<?php

declare(strict_types=1);

namespace Careminate\Notification\Contract;

use Careminate\Mail\Address;

interface NotifiableInterface
{
    public function identifier(): string;
    public function email(): ?Address;
}
