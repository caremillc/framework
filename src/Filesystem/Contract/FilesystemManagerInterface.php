<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Contract;

interface FilesystemManagerInterface
{
    public function disk(
        ?string $name = null
    ): FilesystemInterface;
}
