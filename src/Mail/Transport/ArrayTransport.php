<?php

declare(strict_types=1);

namespace Careminate\Mail\Transport;

use Careminate\Mail\Contract\TransportInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Message;

final class ArrayTransport implements TransportInterface
{
    /** @var list<Message> */
    private array $messages = [];
    public function send(Message $message): void
    {
        if (count($this->messages) >= 100) {
            throw new MailException('Test transport capacity exceeded.');
        }
        $this->messages[] = $message;
    }
    /** @return list<Message> */
    public function messages(): array
    {
        return $this->messages;
    }
    public function clear(): void
    {
        $this->messages = [];
    }
}
