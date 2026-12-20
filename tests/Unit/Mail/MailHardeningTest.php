<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Mail;

use Careminate\Mail\Address;
use Careminate\Mail\Attachment;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Mailer;
use Careminate\Mail\Message;
use Careminate\Mail\Queue\SendMailJob;
use Careminate\Mail\Transport\ArrayTransport;
use Careminate\Mail\Transport\SmtpTransport;
use PHPUnit\Framework\TestCase;

final class MailHardeningTest extends TestCase
{
    public function testUnicodeHeaderSeparatorRejected(): void
    {
        $this->expectException(MailException::class);
        new Address('user@example.invalid', "Name\u{2028}BCC");
    }

    public function testDuplicateRecipientsRejected(): void
    {
        $this->expectException(MailException::class);
        new Message(new Address('sender@example.invalid'), [new Address('user@example.invalid'), new Address('USER@example.invalid')], 'Report', 'Content');
    }

    public function testAttachmentTraversalRejected(): void
    {
        $this->expectException(MailException::class);
        Attachment::fromDirectory(sys_get_temp_dir(), '../report.txt');
    }

    public function testAggregateAttachmentsRejected(): void
    {
        $attachment = new Attachment('report.txt', str_repeat('x', 4 * 1024 * 1024));
        $this->expectException(MailException::class);
        new Message(new Address('sender@example.invalid'), [new Address('user@example.invalid')], 'Report', 'Content', null, [$attachment, $attachment, $attachment]);
    }

    public function testUnauthorizedSenderRejectedBeforeDelivery(): void
    {
        $transport = new ArrayTransport();
        $mailer = new Mailer($transport, null, new Address('allowed@example.invalid'));
        $this->expectException(MailException::class);
        try {
            $mailer->send(new Message(new Address('sender@example.invalid'), [new Address('user@example.invalid')], 'Report', 'Content'));
        } finally {
            self::assertSame([], $transport->messages());
        }
    }

    public function testUnexpectedQueuedFieldRejected(): void
    {
        $transport = new ArrayTransport();
        $job = new SendMailJob(new Mailer($transport));
        $this->expectException(MailException::class);
        try {
            $job->handle(['from' => ['email' => 'sender@example.invalid', 'name' => ''], 'to' => [['email' => 'user@example.invalid', 'name' => '']], 'subject' => 'Report', 'text' => 'Content', 'html' => null, 'transport' => 'smtp']);
        } finally {
            self::assertSame([], $transport->messages());
        }
    }

    public function testInvalidSmtpCredentialPairRejectedWithoutConnection(): void
    {
        $this->expectException(MailException::class);
        new SmtpTransport('smtp.example.invalid', 465, 'user', '');
    }
}
