<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Http\Output;

use Careminate\Http\Contract\HttpOutputInterface;

final class RecordingHttpOutput implements HttpOutputInterface
{
    public bool $sent = false;

    public bool $disconnected = false;

    public ?int $disconnectAfterWrites = null;

    /**
     * @var list<int>
     */
    public array $statuses = [];

    /**
     * @var list<array{
     *     name: string,
     *     value: string,
     *     replace: bool
     * }>
     */
    public array $headers = [];

    /**
     * @var list<string>
     */
    public array $removedHeaders = [];

    /**
     * @var list<string>
     */
    public array $chunks = [];

    public function headersSent(): bool
    {
        return $this->sent;
    }

    public function setStatusCode(int $status): void
    {
        $this->statuses[] = $status;
    }

    public function sendHeader(
        string $name,
        string $value,
        bool $replace = true
    ): void {
        $this->headers[] = [
            'name' => $name,
            'value' => $value,
            'replace' => $replace,
        ];
    }

    public function removeHeader(string $name): void
    {
        $this->removedHeaders[] = $name;
    }

    public function write(string $content): void
    {
        $this->chunks[] = $content;
    }

    public function isClientDisconnected(): bool
    {
        return $this->disconnected
            || (
                $this->disconnectAfterWrites !== null
                && count($this->chunks)
                    >= $this->disconnectAfterWrites
            );
    }

    public function body(): string
    {
        return implode('', $this->chunks);
    }

    /**
     * @return list<string>
     */
    public function headerValues(string $name): array
    {
        $values = [];

        foreach ($this->headers as $header) {
            if (
                strcasecmp(
                    $header['name'],
                    $name
                ) === 0
            ) {
                $values[] = $header['value'];
            }
        }

        return $values;
    }
}
