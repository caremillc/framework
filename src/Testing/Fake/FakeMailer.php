<?php

declare(strict_types=1);

namespace Careminate\Testing\Fake;

use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Message;

final class FakeMailer implements MailerInterface
{
    /** @var list<Message> */
    private array $messages = [];
    public function send(Message $message): void
    {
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
