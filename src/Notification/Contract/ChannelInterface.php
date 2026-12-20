<?php

declare(strict_types=1);

namespace Careminate\Notification\Contract;

use Careminate\Notification\Notification;
use Careminate\Notification\Recipient;

interface ChannelInterface
{
    public function send(Recipient $recipient, Notification $notification): void;
}
