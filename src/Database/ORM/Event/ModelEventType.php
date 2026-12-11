<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event;

enum ModelEventType: string
{
    case Saving = 'saving';

    case Saved = 'saved';

    case Creating = 'creating';

    case Created = 'created';

    case Updating = 'updating';

    case Updated = 'updated';

    case Deleting = 'deleting';

    case Deleted = 'deleted';

    case Retrieved = 'retrieved';

    case Restoring = 'restoring';

    case Restored = 'restored';

    public function isCancellable(): bool
    {
        return match ($this) {
            self::Saving,
            self::Creating,
            self::Updating,
            self::Deleting => true,

            default => false,
        };
    }
}
