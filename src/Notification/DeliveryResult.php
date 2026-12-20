<?php

declare(strict_types=1);

namespace Careminate\Notification;

final readonly class DeliveryResult
{
    public function __construct(public bool $successful)
    {
    }
}
