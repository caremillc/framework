<?php

declare(strict_types=1);

namespace Careminate\Development;

enum GeneratorKind: string
{
    case Controller = 'controller';
    case Model = 'model';
    case Middleware = 'middleware';
    case Provider = 'provider';
    case Command = 'command';
    case Job = 'job';
    case Event = 'event';
    case Listener = 'listener';
    case Policy = 'policy';
    case Test = 'test';

    public function directory(): string
    {
        return match ($this) {
            self::Controller => 'app/Http/Controllers',
            self::Model => 'app/Models',
            self::Middleware => 'app/Http/Middleware',
            self::Provider => 'app/Providers',
            self::Command => 'app/Console/Commands',
            self::Job => 'app/Jobs',
            self::Event => 'app/Events',
            self::Listener => 'app/Listeners',
            self::Policy => 'app/Policies',
            self::Test => 'tests/Feature',
        };
    }

    public function baseNamespace(): string
    {
        return match ($this) {
            self::Controller => 'App\Http\Controllers',
            self::Model => 'App\Models',
            self::Middleware => 'App\Http\Middleware',
            self::Provider => 'App\Providers',
            self::Command => 'App\Console\Commands',
            self::Job => 'App\Jobs',
            self::Event => 'App\Events',
            self::Listener => 'App\Listeners',
            self::Policy => 'App\Policies',
            self::Test => 'App\Tests\Feature',
        };
    }

    public function requiredOption(): ?string
    {
        return match ($this) {
            self::Model => 'table',
            self::Command => 'name',
            self::Listener => 'event',
            default => null,
        };
    }
}
