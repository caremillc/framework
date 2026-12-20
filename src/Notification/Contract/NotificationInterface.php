<?php

declare(strict_types=1);

namespace Careminate\Notification\Contract;

interface NotificationInterface
{
    public function identifier(): string;
    public function subject(): string;
    public function body(): string;
}
