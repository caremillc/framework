<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

/** Construct only from a trusted persistence record, never from request fields. */
final readonly class OwnedUpload
{
    public function __construct(public StoredUpload $file, public int|string $owner)
    {
    }
}
