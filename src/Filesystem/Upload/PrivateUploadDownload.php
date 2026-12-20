<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\Contract\GateInterface;
use Careminate\Filesystem\Upload\Exception\UploadException;
use Careminate\Filesystem\Upload\Exception\UploadNotFoundException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final readonly class PrivateUploadDownload
{
    public function __construct(
        private PrivateUploadStorage $storage,
        private GateInterface $gate,
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
    ) {
    }

    public function respond(?AuthenticatableInterface $identity, OwnedUpload $upload): ResponseInterface
    {
        if (!$this->gate->allows($identity, 'uploads.download', $upload)) {
            return $this->notFound();
        }
        try {
            $contents = $this->storage->read($upload->file->key);
        } catch (UploadNotFoundException) {
            return $this->notFound();
        }

        if (strlen($contents) !== $upload->file->size || !hash_equals($upload->file->sha256, hash('sha256', $contents))) {
            throw new UploadException('Private file integrity check failed.');
        }
        return $this->responses->createResponse(200)
            ->withBody($this->streams->createStream($contents))
            ->withHeader('Content-Type', 'application/octet-stream')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $upload->file->key . '"')
            ->withHeader('Content-Length', (string) strlen($contents))
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'private, no-store');
    }

    private function notFound(): ResponseInterface
    {
        return $this->responses->createResponse(404)->withHeader('Cache-Control', 'no-store');
    }
}
