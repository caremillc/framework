<?php

declare(strict_types=1);

namespace Careminate\Filesystem\Upload;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\Contract\PolicyInterface;

final class OwnedUploadPolicy implements PolicyInterface
{
    public function allows(AuthenticatableInterface $identity, string $ability, object $resource): bool
    {
        return $ability === 'uploads.download'
            && $resource instanceof OwnedUpload
            && $resource->owner === $identity->identifier();
    }
}
