<?php

declare(strict_types=1);

namespace Careminate\Mail\Transport;

use Careminate\Mail\Contract\TransportInterface;
use Careminate\Mail\Message;
use Psr\Log\LoggerInterface;

final readonly class LogTransport implements TransportInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }
    public function send(Message $message): void
    {
        $this->logger->info('Mail simulated; no external delivery.', ['recipients' => count($message->to), 'attachments' => count($message->attachments)]);
    }
}
