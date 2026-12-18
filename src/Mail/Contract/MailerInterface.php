<?php

declare(strict_types=1);

namespace Careminate\Mail\Contract;

use Careminate\Mail\Message;

interface MailerInterface
{
    public function send(Message $message): void;
}
