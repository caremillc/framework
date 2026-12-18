<?php

declare(strict_types=1);

namespace Careminate\Mail\Contract;

use Careminate\Mail\Message;

interface TransportInterface
{
    public function send(Message $message): void;
}
