<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Mail;

use Careminate\Mail\Address;
use Careminate\Mail\Attachment;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Mailer;
use Careminate\Mail\MessageBuilder;
use Careminate\Mail\Queue\QueuedMailer;
use Careminate\Mail\Queue\SendMailJob;
use Careminate\Mail\Transport\ArrayTransport;
use Careminate\Queue\Contract\QueueInterface;
use Careminate\Queue\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class MailTest extends TestCase
{
    private function builder(): MessageBuilder
    {
        return (new MessageBuilder(new Address('sender@example.invalid')))
            ->to(new Address('recipient@example.invalid'))
            ->subject('Report')
            ->text('Ready');
    }

    public function testArrayDelivery(): void
    {
        $transport = new ArrayTransport();
        $message = $this->builder()->build();
        (new Mailer($transport))->send($message);

        self::assertSame([$message], $transport->messages());
        $transport->clear();
        self::assertSame([], $transport->messages());
    }

    public function testInvalidAddress(): void
    {
        $this->expectException(MailException::class);
        new Address('invalid');
    }

    public function testHeaderInjection(): void
    {
        $this->expectException(MailException::class);
        $this->builder()->subject("x\r\nBcc: y")->build();
    }

    public function testMissingRecipient(): void
    {
        $this->expectException(MailException::class);
        (new MessageBuilder(new Address('sender@example.invalid')))->text('Ready')->build();
    }

    public function testAttachment(): void
    {
        $attachment = new Attachment('report.txt', 'data');
        self::assertSame([$attachment], $this->builder()->attach($attachment)->build()->attachments);
    }

    public function testQueueRoundTrip(): void
    {
        $transport = new ArrayTransport();
        $job = new SendMailJob(new Mailer($transport));

        $queue = new class ($job) implements QueueInterface {
            private int $calls = 0;

            public function __construct(private readonly SendMailJob $job)
            {
            }

            /**
             * @param array<string, mixed> $payload
             */
            public function dispatch(
                string $name,
                array $payload = [],
                int $delay = 0,
                ?RetryPolicy $policy = null
            ): string {
                ++$this->calls;

                TestCase::assertSame(1, $this->calls);

                TestCase::assertSame('mail.send', $name);
                TestCase::assertSame(0, $delay);
                TestCase::assertNull($policy);

                $this->job->handle($payload);

                return 'synthetic-id';
            }
        };

        $message = $this->builder()
            ->to(new Address('second@example.invalid', 'Second Recipient'))
            ->html('<p>Ready</p>')
            ->build();

        self::assertSame('synthetic-id', (new QueuedMailer($queue))->dispatch($message));

        $messages = $transport->messages();

        self::assertCount(1, $messages);
        self::assertNotSame($message, $messages[0]);
        self::assertEquals($message, $messages[0]);
        self::assertSame('Ready', $messages[0]->text);
    }

    public function testQueuedAttachmentRejected(): void
    {
        $queue = $this->createMock(QueueInterface::class);
        $queue->expects(self::never())->method('dispatch');
        $this->expectException(MailException::class);
        (new QueuedMailer($queue))->dispatch($this->builder()->attach(new Attachment('a.txt', 'a'))->build());
    }

    public function testInvalidJob(): void
    {
        $this->expectException(MailException::class);
        (new SendMailJob(new Mailer(new ArrayTransport())))->handle([]);
    }
}
