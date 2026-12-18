<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Exception\MailException;

final class MessageBuilder
{
    /** @var list<Address> */
    private array $to = [];
    /** @var list<Attachment> */
    private array $attachments = [];
    private string $subject = '';
    private ?string $text = null;
    private ?string $html = null;
    public function __construct(private readonly Address $from)
    {
    }
    public function to(Address $address): self
    {
        $this->to[] = $address;
        return $this;
    }
    public function subject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }
    public function text(string $text): self
    {
        $this->text = $text;
        return $this;
    }
    public function html(string $html): self
    {
        $this->html = $html;
        return $this;
    }
    public function attach(Attachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }
    public function build(): Message
    {
        if ($this->to === []) {
            throw new MailException('Recipient required.');
        }
        return new Message($this->from, $this->to, $this->subject, $this->text, $this->html, $this->attachments);
    }
}
