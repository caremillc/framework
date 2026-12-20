<?php

declare(strict_types=1);

namespace Careminate\Notification\Contract;

use Careminate\Notification\Recipient;

interface RecipientResolverInterface
{
    public function resolve(string $id): ?Recipient;
}
