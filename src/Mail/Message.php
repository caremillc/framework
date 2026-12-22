<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Exception\MailException;

final readonly class Message
{
    /**
     * @param non-empty-list<Address> $to
     * @param list<Attachment> $attachments
     */
    public function __construct(
        public Address $from,
        public array $to,
        public string $subject,
        public ?string $text = null,
        public ?string $html = null,
        public array $attachments = []
    ) {
        self::validateList($to, Address::class, true);
        self::validateList($attachments, Attachment::class, false);
        if (count($to) > 50 || strlen($subject) > 998 || preg_match('/[\x00-\x1f\x7f]/', $subject) === 1
            || preg_match('//u', $subject) !== 1 || preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $subject) !== 0 || ($text === null && $html === null)
            || strlen($text ?? '') + strlen($html ?? '') > 1024 * 1024 || count($attachments) > 5) {
            throw new MailException('Invalid message.');
        }
        $seen = [];
        foreach ($to as $recipient) {
            $key = strtolower($recipient->email);
            if (isset($seen[$key])) {
                throw new MailException('Duplicate recipient.');
            }
            $seen[$key] = true;
        }
        $bytes = 0;
        foreach ($attachments as $attachment) {
            $bytes += strlen($attachment->contents);
        }
        if ($bytes > 10 * 1024 * 1024) {
            throw new MailException('Attachment total exceeds limit.');
        }
        if (preg_match('//u', $text ?? '') !== 1 || preg_match('//u', $html ?? '') !== 1) {
            throw new MailException('Invalid message encoding.');
        }
    }
    /** @param array<array-key,mixed> $values @param class-string $class */
    private static function validateList(array $values, string $class, bool $required): void
    {
        if (!array_is_list($values) || ($required && $values === [])) {
            throw new MailException('Invalid message list.');
        }
        foreach ($values as $value) {
            if (!$value instanceof $class) {
                throw new MailException('Invalid message list item.');
            }
        }
    }
}
